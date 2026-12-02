<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\RekapBulanan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    /**
     * Show admin dashboard: statistik hari ini, grafik 7 hari, pesanan terbaru.
     */
    public function index(Request $request)
    {
        // Grafik: pesanan masuk per hari (7 hari terakhir, termasuk hari ini)
        $mulai = today()->subDays(6);
        $pesanan7Hari = Order::where('created_at', '>=', $mulai)->get(['created_at', 'sumber']);

        $grafik = collect(range(0, 6))->map(function (int $i) use ($mulai, $pesanan7Hari) {
            $hari = $mulai->copy()->addDays($i);
            $diHari = $pesanan7Hari->filter(fn (Order $o) => $o->created_at->isSameDay($hari));

            return [
                'hari'    => $hari->locale('id')->isoFormat('ddd'),
                'web'     => $diHari->where('sumber', 'web')->count(),
                'chatbot' => $diHari->where('sumber', 'chatbot')->count(),
            ];
        })->all();

        $admin = $request->user();

        return view('pages.admin.dashboard', [
            'statistik'    => $this->statistik(),
            'grafik'       => $grafik,
            'pesananMasuk' => $this->pesananMasuk(),
            'tanggal'      => now()->locale('id')->isoFormat('dddd, D MMM Y'),
            'admin'        => ['nama' => $admin->name, 'inisial' => $admin->inisial],
        ]);
    }

    /**
     * Data terbaru untuk tampilan "live" admin (dipanggil berkala oleh browser):
     * badge sidebar selalu; statistik & pesanan masuk hanya kalau ?dashboard=1.
     */
    public function live(Request $request)
    {
        $data = ['badge' => Order::badgeAdmin()];

        if ($request->boolean('dashboard')) {
            $data['statistik'] = $this->statistik();
            $data['pesanan_masuk'] = $this->pesananMasuk();
        }

        return response()->json($data)->header('Cache-Control', 'no-store');
    }

    private function statistik(): array
    {
        $hariIni = Order::whereDate('created_at', today())->get(['id', 'sumber']);

        $lunasHariIni = Order::whereDate('verified_at', today())
            ->whereIn('status', Order::STATUS_ADMIN)
            ->get(['total']);

        return [
            [
                'label' => 'Pesanan hari ini',
                'nilai' => (string) $hariIni->count(),
                'ket'   => $hariIni->where('sumber', 'web')->count() . ' web · ' . $hariIni->where('sumber', 'chatbot')->count() . ' chatbot',
                'warna' => 'text-navy',
            ],
            [
                'label' => 'Menunggu verifikasi',
                'nilai' => (string) Order::where('status', Order::MENUNGGU)->count(),
                'ket'   => 'Bukti QRIS perlu dicek',
                'warna' => 'text-brand',
            ],
            [
                'label' => 'Siap diambil',
                'nilai' => (string) Order::where('status', Order::SIAP)->count(),
                'ket'   => 'Menunggu pelanggan datang',
                'warna' => 'text-success',
            ],
            [
                'label' => 'Pendapatan hari ini',
                'nilai' => $this->rupiahSingkat($lunasHariIni->sum('total')),
                'ket'   => 'Dari ' . $lunasHariIni->count() . ' pesanan lunas',
                'warna' => 'text-navy',
            ],
        ];
    }

    private function pesananMasuk(): array
    {
        return Order::with('printJobs')->latest('id')->take(5)->get()->map(fn (Order $o) => [
            'id'        => $o->kode ?? 'Pesanan #' . $o->id,
            'pelanggan' => $o->nama,
            'sumber'    => ucfirst($o->sumber) . ($o->printJobs->isNotEmpty() ? ' + Cetak' : ''),
            'total'     => $o->total,
            'status'    => $o->status_label,
            'waktu'     => $o->created_at->isToday() ? $o->created_at->format('H:i')
                : ($o->created_at->isYesterday() ? 'Kemarin' : $o->created_at->locale('id')->isoFormat('D MMM')),
        ])->all();
    }

    /**
     * Unduh rekap 1 bulan ke Excel. GET /admin/rekap?bulan=2026-11 (default: bulan ini).
     */
    public function rekap(Request $request, RekapBulanan $rekap)
    {
        $request->validate([
            'bulan' => ['nullable', 'date_format:Y-m', 'before_or_equal:' . now(RekapBulanan::ZONA)->format('Y-m')],
        ], [
            'bulan.date_format'     => 'Pilih bulan rekap yang valid.',
            'bulan.before_or_equal' => 'Bulan rekap tidak boleh melewati bulan ini.',
        ]);

        [$tahun, $bulan] = array_map('intval', explode('-', $request->input('bulan') ?: now(RekapBulanan::ZONA)->format('Y-m')));

        $path = tempnam(sys_get_temp_dir(), 'rekap');
        $rekap->tulis($tahun, $bulan, $path);

        return response()->download($path, $rekap->namaFile($tahun, $bulan), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /**
     * Cek Order ID saat pelanggan datang mengambil pesanan (dipanggil via fetch).
     */
    public function cekOrder(string $kode)
    {
        $order = Order::with(['items', 'printJobs'])
            ->where('kode', Str::upper(trim($kode)))
            ->first();

        if (! $order) {
            return response()->json(['ditemukan' => false], 404);
        }

        return response()->json([
            'ditemukan' => true,
            'id'        => $order->id,
            'kode'      => $order->kode,
            'status'    => $order->status_label,
            'siap'      => $order->status === Order::SIAP,
            'info'      => $order->nama . ' · ' . $order->ringkasan . ' · Lunas Rp' . number_format($order->total, 0, ',', '.'),
        ]);
    }

    /**
     * Rp1.240.000 → "Rp1,24 jt"; di bawah sejuta ditulis lengkap.
     */
    private function rupiahSingkat(int $angka): string
    {
        return $angka >= 1_000_000
            ? 'Rp' . rtrim(rtrim(number_format($angka / 1_000_000, 2, ',', '.'), '0'), ',') . ' jt'
            : 'Rp' . number_format($angka, 0, ',', '.');
    }
}
