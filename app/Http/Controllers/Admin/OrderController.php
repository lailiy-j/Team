<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PrintJob;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /**
     * Kelola pesanan: daftar + detail (difilter tab/cari di browser).
     */
    public function index()
    {
        $pesanan = Order::with(['items', 'printJobs', 'user'])
            ->latest('id')
            ->take(200)
            ->get()
            ->map(fn (Order $o) => $this->toArray($o));

        return view('pages.admin.pesanan', [
            'pesanan' => $pesanan,
            'tab'     => ['Semua', 'Menunggu Verifikasi', 'Diproses', 'Siap Diambil', 'Selesai', 'Ditolak'],
        ]);
    }

    /**
     * Pesanan yang baru masuk / berubah sejak pengecekan terakhir (polling halaman Kelola Pesanan).
     * GET /admin/pesanan/terbaru?sejak=<waktu ISO dari respons sebelumnya>
     */
    public function terbaru(Request $request)
    {
        $request->validate(['sejak' => ['required', 'date']]);

        $sekarang = now();
        $pesanan = Order::with(['items', 'printJobs', 'user'])
            ->where('updated_at', '>=', Carbon::parse($request->input('sejak'))->subSecond())
            ->latest('id')
            ->take(50)
            ->get()
            ->map(fn (Order $o) => $this->toArray($o));

        return response()->json([
            'pesanan' => $pesanan,
            'sejak'   => $sekarang->toIso8601String(),
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * Verifikasi pembayaran → terbitkan Order ID, kurangi stok, tambah terjual, status jadi Diproses.
     * Stok di database baru berkurang di sini (bukan saat checkout).
     */
    public function verifikasi(Request $request, Order $order)
    {
        abort_unless($order->status === Order::MENUNGGU, 422, 'Pesanan ini sudah diproses sebelumnya.');

        $hasil = DB::transaction(function () use ($request, $order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($order->status !== Order::MENUNGGU) {
                return 'Pesanan ini sudah diproses admin lain.';
            }

            $order->load('items');
            $daftarProduk = Product::whereIn('id', $order->items->pluck('product_id')->filter())
                ->lockForUpdate()->get()->keyBy('id');

            foreach ($order->items as $item) {
                $p = $daftarProduk[$item->product_id] ?? null;
                if ($p && $p->stok < $item->qty) {
                    return 'Stok ' . $p->nama . ' tinggal ' . $p->stok . ', pesanan butuh ' . $item->qty . '. Tambah stok atau tolak pesanan.';
                }
            }

            // Pembayaran diterima → stok berkurang & jumlah terjual bertambah
            foreach ($order->items as $item) {
                if ($p = $daftarProduk[$item->product_id] ?? null) {
                    $p->decrement('stok', $item->qty);
                    $p->increment('terjual', $item->qty);
                }
            }

            $order->status = Order::DIPROSES;
            $order->verified_at = now();
            $order->verified_by = $request->user()->id;
            $order->terbitkanKode();

            return $order;
        });

        if (is_string($hasil)) {
            return response()->json(['pesan' => $hasil], 422);
        }

        return response()->json([
            'pesan'   => 'Pembayaran terverifikasi · Order ID ' . $hasil->kode . ' terbit',
            'pesanan' => $this->toArray($hasil->fresh(['items', 'printJobs', 'user'])),
        ]);
    }

    /**
     * Tolak bukti pembayaran (wajib isi alasan).
     */
    public function tolak(Request $request, Order $order)
    {
        abort_unless($order->status === Order::MENUNGGU, 422, 'Hanya pesanan yang menunggu verifikasi yang bisa ditolak.');

        $data = $request->validate([
            'alasan' => ['required', 'string', 'max:255'],
        ], ['alasan.required' => 'Alasan penolakan wajib diisi.']);

        $hasil = DB::transaction(function () use ($order, $data) {
            $order = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($order->status !== Order::MENUNGGU) {
                return null;
            }

            // Stok tidak disentuh: belum pernah dipotong karena pembayaran belum diverifikasi
            $order->status = Order::DITOLAK;
            $order->alasan_tolak = $data['alasan'];
            $order->save();

            return $order;
        });

        abort_unless($hasil, 422, 'Pesanan ini sudah diproses admin lain.');
        $order = $hasil;

        return response()->json([
            'pesan'   => 'Bukti pembayaran ditolak',
            'pesanan' => $this->toArray($order->load(['items', 'printJobs', 'user'])),
        ]);
    }

    /**
     * Ubah status setelah diverifikasi: Diproses / Siap Diambil / Selesai.
     */
    public function ubahStatus(Request $request, Order $order)
    {
        abort_unless($order->sudahDiverifikasi(), 422, 'Verifikasi pembayaran dulu sebelum mengubah status.');

        $data = $request->validate([
            'status' => ['required', Rule::in(Order::STATUS_ADMIN)],
        ]);

        $order->status = $data['status'];
        $order->selesai_at = $data['status'] === Order::SELESAI ? now() : null;
        $order->save();

        // Pesanan diambil → antrian cetaknya ikut selesai
        if ($order->status === Order::SELESAI) {
            $order->printJobs()->update(['status_cetak' => 'selesai']);
        }

        return response()->json([
            'pesan'   => ($order->kode ?? '#' . $order->id) . ' → ' . $order->status_label,
            'pesanan' => $this->toArray($order->load(['items', 'printJobs', 'user'])),
        ]);
    }

    /**
     * Unduh file cetak pelanggan (private).
     */
    public function unduhCetak(PrintJob $printJob)
    {
        abort_unless(Storage::disk('local')->exists($printJob->file_path), 404);

        return Storage::disk('local')->download($printJob->file_path, $printJob->file_nama);
    }

    /**
     * Data satu pesanan untuk tampilan admin (dipakai juga oleh JS setelah aksi).
     */
    private function toArray(Order $o): array
    {
        $waktu = $o->created_at;

        return [
            'id'     => $o->id,
            'kode'   => $o->kode,
            'nama'   => $o->nama,
            'hp'     => $o->whatsapp,
            'email'  => $o->user?->email,
            'email_terverifikasi' => (bool) $o->user?->hasVerifiedEmail(),
            'sumber' => ucfirst($o->sumber),
            'total'  => $o->total,
            'status' => $o->status_label,
            'kunci'  => $o->status,
            'waktu'  => $waktu->isToday() ? $waktu->format('H:i') : ($waktu->isYesterday() ? 'Kemarin' : $waktu->locale('id')->isoFormat('D MMM')),
            'catatan' => $o->catatan,
            'alasan' => $o->alasan_tolak,
            'items'  => $o->items->map(fn (OrderItem $i) => [
                $i->nama . ($i->warna ? ' (' . $i->warna . ')' : '') . ' × ' . $i->qty, $i->subtotal,
            ])->concat($o->printJobs->map(fn (PrintJob $p) => [
                'Cetak ' . $p->jumlah_halaman . ' hal × ' . $p->salinan . ' · ' . $p->file_nama, $p->harga,
            ]))->values(),
            'cetak'  => $o->printJobs->map(fn (PrintJob $p) => [
                'nama'   => $p->file_nama,
                'detail' => $p->detail,
                'url'    => route('admin.cetak.unduh', $p),
            ])->values(),
            'bukti'  => route('admin.pesanan.bukti', $o),
            'nota'   => route('nota', $o),
        ];
    }
}
