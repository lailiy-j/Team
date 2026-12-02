<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PrintJob;
use App\Notifications\StatusPesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PrintQueueController extends Controller
{
    /**
     * Papan antrian cetak: hanya pesanan yang sudah diverifikasi (lunas).
     */
    public function index()
    {
        $antrian = PrintJob::with('order')
            ->diAntrian()
            ->oldest('id')
            ->get()
            ->map(fn (PrintJob $p) => $this->toArray($p));

        return view('pages.admin.pesanan-cetak', ['antrian' => $antrian]);
    }

    /**
     * Pindah kolom: baru → dicetak → siap → selesai (hanya maju satu langkah).
     */
    public function ubahStatus(Request $request, PrintJob $printJob)
    {
        $printJob->load('order');
        $order = $printJob->order;

        abort_unless($order && in_array($order->status, [Order::DIPROSES, Order::SIAP], true), 422, 'Pesanan ini belum diverifikasi atau sudah selesai.');

        $tujuan = PrintJob::LANJUT[$printJob->status_cetak] ?? null;
        abort_unless($tujuan && $request->input('status') === $tujuan, 422, 'Urutan status cetak tidak valid.');

        // Langkah terakhir: pelanggan datang, Order ID dari nota harus cocok
        if ($tujuan === PrintJob::SELESAI) {
            abort_unless($order->status === Order::SIAP, 422, 'Pesanan belum siap diambil.');
            abort_unless(Str::upper(trim((string) $request->input('kode'))) === $order->kode, 422, 'Order ID tidak cocok dengan nota pelanggan.');
        }

        $statusLama = $order->status;

        DB::transaction(function () use ($printJob, $order, $tujuan) {
            // status_cetak sengaja tidak ada di $fillable (tidak boleh diisi dari form pelanggan)
            $printJob->status_cetak = $tujuan;
            $printJob->save();

            if ($tujuan === PrintJob::SIAP && $order->status === Order::DIPROSES
                && $order->printJobs()->where('status_cetak', '!=', PrintJob::SIAP)->doesntExist()) {
                // Semua file cetak pesanan ini sudah siap → pesanan siap diambil
                $order->status = Order::SIAP;
                $order->save();
            }

            if ($tujuan === PrintJob::SELESAI) {
                // Pesanan sudah diambil: seluruh pesanan & cetakannya selesai
                $order->status = Order::SELESAI;
                $order->selesai_at = now();
                $order->save();
                $order->printJobs()->update(['status_cetak' => PrintJob::SELESAI]);
            }
        });

        if ($order->status === Order::SIAP && $statusLama === Order::DIPROSES) {
            $order->kabariPelanggan(StatusPesanan::SIAP);
        }

        $printJob->refresh()->load('order');

        return response()->json([
            'pesan'   => match ($tujuan) {
                PrintJob::DICETAK => $order->kode . ' → Sedang dicetak',
                PrintJob::SIAP    => $order->kode . ' → Siap diambil' . ($printJob->order->status === Order::SIAP ? ' (pelanggan dikabari di dashboard)' : ''),
                default           => $order->kode . ' selesai diambil',
            },
            'antrian' => $tujuan === PrintJob::SELESAI ? null : $this->toArray($printJob),
            'pesanan_selesai' => $tujuan === PrintJob::SELESAI ? $order->id : null,
        ]);
    }

    private function toArray(PrintJob $p): array
    {
        $disk = Storage::disk('local');
        $ukuran = $disk->exists($p->file_path) ? $disk->size($p->file_path) : 0;

        return [
            'id'       => $p->id,
            'order_id' => $p->order->id,
            'kode'     => $p->order->kode,
            'waktu'    => ($p->order->verified_at ?? $p->created_at)->isToday()
                ? ($p->order->verified_at ?? $p->created_at)->format('H:i')
                : ($p->order->verified_at ?? $p->created_at)->locale('id')->isoFormat('D MMM'),
            'kolom'    => $p->status_cetak,
            'file'     => $p->file_nama,
            'ukuran'   => $ukuran >= 1048576 ? number_format($ukuran / 1048576, 1, ',', '.') . ' MB' : max(1, round($ukuran / 1024)) . ' KB',
            'kertas'   => $p->ukuran,
            'halaman'  => $p->halaman,
            'salinan'  => $p->salinan,
            'jenis'    => $p->jenis === 'warna' ? 'Warna' : 'B/W',
            'catatan'  => $p->catatan,
            'nama'     => $p->order->nama,
            'url'      => route('admin.cetak.unduh', $p),
        ];
    }
}
