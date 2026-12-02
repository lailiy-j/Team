<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PrintJob;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class NotaController extends Controller
{
    /**
     * Nota digital. Hanya pemilik pesanan (atau admin) yang boleh membuka.
     */
    public function show(Request $request, Order $order)
    {
        $this->pastikanBoleh($request, $order);

        $order->load(['items', 'printJobs']);

        $items = $order->items->map(fn (OrderItem $i) => [
            'nama'  => $i->nama . ($i->warna ? ' (' . $i->warna . ')' : '') . ' × ' . $i->qty,
            'harga' => $i->subtotal,
        ])->concat($order->printJobs->map(fn (PrintJob $p) => [
            'nama'  => 'Cetak · ' . $p->file_nama . ' (' . $p->jumlah_halaman . ' hal × ' . $p->salinan . ')',
            'harga' => $p->harga,
        ]))->all();

        $nota = [
            'id'       => $order->id,
            'order_id' => $order->kode,
            'waktu'    => ($order->verified_at ?? $order->created_at)->locale('id')->isoFormat('D MMM Y, HH:mm') . ' WIB',
            'nama'     => $order->nama,
            'metode'   => 'QRIS Toko · bukti diverifikasi admin',
            'ambil'    => config('app.alamat_toko'),
            'status'   => $order->tahap,
            'items'    => $items,
            'total'    => $order->total,
            'ditolak'  => $order->status === Order::DITOLAK,
            'alasan'   => $order->alasan_tolak,
            // Admin juga bisa membuka nota, tapi hanya pemilik yang boleh mengunggah ulang bukti
            'bisa_unggah_ulang' => $order->status === Order::DITOLAK && $order->user_id === $request->user()->id,
        ];

        return view('pages.user.nota', [
            'nota'     => $nota,
            'menunggu' => $order->status === Order::MENUNGGU,
            'qr'       => $order->kode ? $this->qrSvg($order->kode) : null,
        ]);
    }

    /**
     * Unduh nota sebagai file PDF (hanya setelah Order ID terbit).
     */
    public function pdf(Request $request, Order $order)
    {
        $this->pastikanBoleh($request, $order);
        abort_unless($order->kode && $order->sudahDiverifikasi(), 404);

        $order->load(['items', 'printJobs']);

        $pdf = Pdf::loadView('pdf.nota', [
            'order' => $order,
            'waktu' => ($order->verified_at ?? $order->created_at)->locale('id')->isoFormat('D MMMM Y, HH:mm') . ' WIB',
            // dompdf menampilkan SVG lewat <img>, bukan <svg> langsung (dan tidak butuh ekstensi GD)
            'qr'    => 'data:image/svg+xml;base64,' . base64_encode($this->qrSvg($order->kode, 160)),
        ])->setPaper('a5');

        return $pdf->download('Nota-' . $order->kode . '.pdf');
    }

    /**
     * Gambar bukti pembayaran (file private). Untuk pemilik & admin.
     */
    public function bukti(Request $request, Order $order)
    {
        $this->pastikanBoleh($request, $order);
        abort_unless(Storage::disk('local')->exists($order->bukti_path), 404);

        return response()->file(Storage::disk('local')->path($order->bukti_path));
    }

    /**
     * QR berisi Order ID, di-scan admin saat pengambilan barang.
     */
    private function qrSvg(string $teks, int $ukuran = 96): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($ukuran, 1), new SvgImageBackEnd()));

        // Buang deklarasi XML supaya bisa ditempel langsung di HTML
        return preg_replace('/^<\?xml[^>]*>\s*/', '', $writer->writeString($teks));
    }

    /**
     * Pesanan orang lain dianggap tidak ada (404) supaya ID tidak bisa ditebak-tebak.
     */
    private function pastikanBoleh(Request $request, Order $order): void
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $order->user_id === $user->id, 404);
    }
}
