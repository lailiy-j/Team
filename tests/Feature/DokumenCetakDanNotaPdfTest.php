<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PrintJob;
use App\Models\User;
use App\Services\HitungHalamanDokumen;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class DokumenCetakDanNotaPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->user = $this->pelanggan(['whatsapp' => '081234567890']);
    }

    /** PDF asli (valid, dengan tabel xref) berisi $jumlah halaman kosong. */
    private function pdf(int $jumlah, string $nama = 'dokumen.pdf'): UploadedFile
    {
        $objek = [1 => '<< /Type /Catalog /Pages 2 0 R >>'];
        $kids = [];
        for ($i = 0; $i < $jumlah; $i++) {
            $kids[] = (3 + $i) . ' 0 R';
        }
        $objek[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $jumlah . ' >>';
        for ($i = 0; $i < $jumlah; $i++) {
            $objek[3 + $i] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] >>';
        }

        $isi = "%PDF-1.4\n";
        $posisi = [];
        foreach ($objek as $no => $badan) {
            $posisi[$no] = strlen($isi);
            $isi .= "{$no} 0 obj\n{$badan}\nendobj\n";
        }
        $xref = strlen($isi);
        $isi .= 'xref' . "\n0 " . (count($objek) + 1) . "\n0000000000 65535 f \n";
        foreach ($posisi as $p) {
            $isi .= sprintf("%010d 00000 n \n", $p);
        }
        $isi .= 'trailer << /Size ' . (count($objek) + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

        return UploadedFile::fake()->createWithContent($nama, $isi);
    }

    private function docx(?int $halaman): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<w:document/>');
        if ($halaman !== null) {
            $zip->addFromString('docProps/app.xml', "<Properties><Pages>{$halaman}</Pages></Properties>");
        }
        $zip->close();

        return UploadedFile::fake()->createWithContent('laporan.docx', file_get_contents($path));
    }

    private function dataCetak(UploadedFile $dokumen, string $halaman): array
    {
        return ['dokumen' => $dokumen, 'jenis' => 'bw', 'ukuran' => 'A4', 'halaman' => $halaman, 'salinan' => 1];
    }

    // ================= DETEKSI HALAMAN =================

    public function test_hitung_halaman_pdf_docx_dan_gambar(): void
    {
        $h = new HitungHalamanDokumen();

        // Simpan objek file di variabel: file sementara terhapus begitu objeknya dibuang
        [$pdf, $docx, $docxKosong] = [$this->pdf(7), $this->docx(12), $this->docx(null)];
        $this->assertSame(7, $h->hitung($pdf->getRealPath(), 'pdf'));
        $this->assertSame(12, $h->hitung($docx->getRealPath(), 'docx'));
        $this->assertNull($h->hitung($docxKosong->getRealPath(), 'docx'));
        $this->assertSame(1, $h->hitung('apa-saja.png', 'png'));

        // Hitungan "pasti" (dipakai untuk menolak input) hanya dari PDF terbaca parser & gambar
        $this->assertSame(7, $h->hitungPasti($pdf->getRealPath(), 'pdf'));
        $this->assertNull($h->hitungPasti($docx->getRealPath(), 'docx'));
        $this->assertSame(1, $h->hitungPasti('apa-saja.jpg', 'jpg'));

        $rusak = UploadedFile::fake()->createWithContent('rusak.pdf', 'bukan pdf');
        $this->assertNull($h->hitung($rusak->getRealPath(), 'pdf'));
    }

    public function test_endpoint_hitung_halaman(): void
    {
        // Tamu tidak boleh mengunggah berkas untuk dibaca server
        $this->postJson('/layanan-cetak/hitung-halaman', ['dokumen' => $this->pdf(5)])->assertUnauthorized();

        $this->actingAs($this->user)->postJson('/layanan-cetak/hitung-halaman', ['dokumen' => $this->pdf(5)])
            ->assertOk()->assertJson(['halaman' => 5]);

        $this->actingAs($this->user)->postJson('/layanan-cetak/hitung-halaman', ['dokumen' => UploadedFile::fake()->create('virus.exe', 10)])
            ->assertStatus(422);

        // File tidak disimpan
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_rentang_halaman_tidak_boleh_melebihi_isi_dokumen(): void
    {
        $this->actingAs($this->user)->post('/layanan-cetak', $this->dataCetak($this->pdf(10), '1-5, 11'))
            ->assertSessionHasErrors(['halaman' => 'Dokumen ini hanya 10 halaman. Ubah halaman yang dicetak, mis. 1-10.']);
        $this->assertSame(0, PrintJob::count());

        $this->actingAs($this->user)->post('/layanan-cetak', $this->dataCetak($this->pdf(10), '1-10'))
            ->assertRedirect(route('keranjang'));
        $this->assertSame(10, PrintJob::firstOrFail()->jumlah_halaman);

        // Jumlah halaman tidak terdeteksi → rentang dari pelanggan tetap diterima
        $this->actingAs($this->user)->post('/layanan-cetak', $this->dataCetak($this->docx(null), '1-40'))
            ->assertRedirect(route('keranjang'));
        $this->assertSame(2, PrintJob::count());

        // Metadata DOCX bisa basi ("3 halaman" padahal 12) → hanya petunjuk, tidak menolak
        $this->actingAs($this->user)->post('/layanan-cetak', $this->dataCetak($this->docx(3), '1-12'))
            ->assertRedirect(route('keranjang'));
        $this->assertSame(3, PrintJob::count());

        // PDF yang tidak bisa dibaca parser (hitungan cadangan) juga tidak dipakai untuk menolak
        $rusak = UploadedFile::fake()->createWithContent('rusak.pdf', "%PDF-1.4\n1 0 obj << /Type /Page >> endobj\n%%EOF");
        $this->actingAs($this->user)->post('/layanan-cetak', $this->dataCetak($rusak, '1-5'))
            ->assertRedirect(route('keranjang'));
        $this->assertSame(4, PrintJob::count());
    }

    public function test_halaman_terbesar(): void
    {
        $this->assertSame(30, PrintJob::halamanTerbesar('1-5, 8, 30-12'));
        $this->assertSame(1, PrintJob::halamanTerbesar('1'));
    }

    // ================= NOTA PDF =================

    public function test_unduh_nota_pdf_setelah_diverifikasi(): void
    {
        $this->seed([CategorySeeder::class, ProductSeeder::class]);
        $this->actingAs($this->user)->post('/layanan-cetak', $this->dataCetak($this->pdf(3), '1-3'));
        $this->actingAs($this->user)->post('/checkout', [
            'nama' => 'Ainun Rara', 'whatsapp' => '081234567890',
            'bukti' => UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'),
        ]);
        $order = Order::latest('id')->firstOrFail();

        // Belum diverifikasi → belum ada PDF
        $this->actingAs($this->user)->get("/nota/{$order->id}/pdf")->assertNotFound();

        $this->actingAs($this->admin())->postJson("/admin/pesanan/{$order->id}/verifikasi")->assertOk();
        $order->refresh();

        $res = $this->actingAs($this->user)->get("/nota/{$order->id}/pdf")->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $res->getContent());
        $res->assertDownload('Nota-' . $order->kode . '.pdf');

        $this->actingAs($this->user)->get("/nota/{$order->id}")->assertSee(route('nota.pdf', $order->id));

        // Pelanggan lain tidak bisa mengunduh
        $this->actingAs($this->pelanggan())->get("/nota/{$order->id}/pdf")->assertNotFound();
    }
}
