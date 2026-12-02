<?php

namespace Tests\Feature;

use App\Models\ChatMessage;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/**
 * Lampiran 📎 di chatbot: pilihan Cetak / Cari barang + informasi batasan layanan.
 */
class ChatbotLampiranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, ProductSeeder::class]);
        config(['chatbot.llm.key' => null]);
        Storage::fake('local');
        Http::fake(); // tidak boleh ada panggilan ke layanan luar
    }

    private function docx(string $teks): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::OVERWRITE);
        $paragraf = implode('', array_map(
            fn ($baris) => '<w:p><w:r><w:t>' . htmlspecialchars($baris, ENT_XML1) . '</w:t></w:r></w:p>',
            explode("\n", $teks),
        ));
        $zip->addFromString('word/document.xml', '<w:document xmlns:w="w"><w:body>' . $paragraf . '</w:body></w:document>');
        $zip->close();

        return UploadedFile::fake()->createWithContent('daftar-belanja.docx', file_get_contents($path));
    }

    /** PDF asli berisi teks (dengan font & tabel xref) supaya bisa dibaca parser. */
    private function pdf(string $teks, string $nama = 'daftar.pdf'): UploadedFile
    {
        $isiHalaman = $teks === '' ? '' : 'BT /F1 12 Tf 72 720 Td (' . addcslashes($teks, '()\\') . ') Tj ET';
        $objek = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
            4 => '<< /Length ' . strlen($isiHalaman) . " >>\nstream\n" . $isiHalaman . "\nendstream",
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $isi = "%PDF-1.4\n";
        $posisi = [];
        foreach ($objek as $no => $badan) {
            $posisi[$no] = strlen($isi);
            $isi .= "{$no} 0 obj\n{$badan}\nendobj\n";
        }
        $xref = strlen($isi);
        $isi .= "xref\n0 6\n0000000000 65535 f \n";
        foreach ($posisi as $p) {
            $isi .= sprintf("%010d 00000 n \n", $p);
        }
        $isi .= "trailer << /Size 6 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

        return UploadedFile::fake()->createWithContent($nama, $isi);
    }

    private function cari(UploadedFile $file)
    {
        return $this->actingAs($this->pelanggan())
            ->post('/chatbot/lampiran', ['aksi' => 'cari', 'dokumen' => $file], ['Accept' => 'application/json'])
            ->assertOk();
    }

    public function test_tamu_diminta_login_sebelum_cari_barang_dan_berkas_tidak_dibaca(): void
    {
        $res = $this->post('/chatbot/lampiran', ['aksi' => 'cari', 'dokumen' => $this->docx('pulpen dan buku tulis')], ['Accept' => 'application/json'])
            ->assertOk();

        $this->assertStringContainsString('perlu masuk (login)', $res->json('reply.reply'));
        $this->assertSame(route('login'), $res->json('reply.action.url'));
        $this->assertSame([], $res->json('reply.products'));

        // Tanpa berkas pun (seperti yang dikirim JS untuk tamu) jawabannya sama, bukan error validasi
        $this->postJson('/chatbot/lampiran', ['aksi' => 'cari'])->assertOk()->assertJsonPath('reply.action.label', 'Masuk / Daftar');

        // Pilihan cetak/cari tetap bisa dilihat tamu (tidak ada berkas yang diunggah)
        $this->postJson('/chatbot/lampiran', ['aksi' => 'pilih', 'nama' => 'a.pdf', 'ekstensi' => 'pdf'])->assertOk();
    }

    // ================= PILIHAN SAAT BERKAS DILAMPIRKAN =================

    public function test_dokumen_mendapat_pilihan_cetak_atau_cari_barang(): void
    {
        $res = $this->postJson('/chatbot/lampiran', ['aksi' => 'pilih', 'nama' => 'daftar.pdf', 'ekstensi' => 'pdf'])->assertOk();

        $this->assertSame(['print', 'search'], $res->json('reply.attachment_actions'));
        $this->assertStringContainsString('"daftar.pdf"', $res->json('reply.reply'));

        // Riwayat hanya mencatat nama berkas
        $this->assertTrue(ChatMessage::where('sender', 'user')->where('message', '📎 daftar.pdf')->exists());
    }

    public function test_gambar_hanya_bisa_dicetak_dan_diberi_tahu_batasannya(): void
    {
        $res = $this->postJson('/chatbot/lampiran', ['aksi' => 'pilih', 'nama' => 'foto-rak.jpg', 'ekstensi' => 'jpg'])->assertOk();

        $this->assertSame(['print'], $res->json('reply.attachment_actions'));
        $this->assertStringContainsString('hanya bisa membantu MENCETAK', $res->json('reply.reply'));
        $this->assertStringContainsString('belum bisa mengenali barang di dalam foto', $res->json('reply.reply'));
    }

    // ================= CARI BARANG DARI DOKUMEN =================

    public function test_cari_barang_dari_daftar_belanja_docx(): void
    {
        $res = $this->cari($this->docx("Daftar kebutuhan sekolah Rara\n- Pulpen 2 buah\n- Buku tulis 5\n- Penghapus\n- Penggaris 30 cm"));

        $nama = collect($res->json('reply.products'))->pluck('name');
        $this->assertContains('Pulpen Gel 0.5 mm', $nama);
        $this->assertContains('Buku Tulis 58 Lembar', $nama);
        $this->assertContains('Penghapus Putih Kecil', $nama);
        $this->assertContains('Penggaris Besi 30 cm', $nama);
        $this->assertNotContains('Spidol Whiteboard Hitam', $nama); // tidak disebut
        $this->assertSame('Dari dokumen', $res->json('reply.products.0.label'));
        $this->assertStringContainsString('barang yang ada di katalog', $res->json('reply.reply'));
        $this->assertSame(['print'], $res->json('reply.attachment_actions')); // masih bisa dicetak juga

        // Berkas tidak disimpan di server
        $this->assertSame([], Storage::disk('local')->allFiles());
        Http::assertNothingSent();
    }

    public function test_cari_barang_dari_pdf_berteks(): void
    {
        $res = $this->cari($this->pdf('Tolong siapkan pensil 2B dan stabilo kuning'));

        $nama = collect($res->json('reply.products'))->pluck('name');
        $this->assertContains('Pensil 2B Kayu', $nama);
        $this->assertContains('Stabilo Highlighter Kuning', $nama);
    }

    public function test_kata_kunci_kategori_menampilkan_produk_kategori_itu(): void
    {
        // "krayon" tidak ada di nama produk, tapi kata kunci kategori Gambar & Seni
        $res = $this->cari($this->docx('Beli krayon untuk adik'));

        $this->assertSame(['Pensil Warna Isi 12'], collect($res->json('reply.products'))->pluck('name')->all());
    }

    public function test_dokumen_tanpa_barang_katalog_diberi_penjelasan(): void
    {
        $res = $this->cari($this->docx('Bab 1 Pendahuluan. Latar belakang penelitian ini adalah transformasi digital UMKM.'));

        $this->assertSame([], $res->json('reply.products'));
        $this->assertStringContainsString('tidak menemukan nama barang', $res->json('reply.reply'));
        $this->assertSame(['print'], $res->json('reply.attachment_actions'));
    }

    public function test_pdf_scan_tanpa_teks_dan_gambar_diberi_tahu_batasannya(): void
    {
        $res = $this->cari($this->pdf('', 'hasil-scan.pdf'));
        $this->assertStringContainsString('tidak bisa membaca teks', $res->json('reply.reply'));

        $res = $this->cari(UploadedFile::fake()->create('foto.png', 50, 'image/png'));
        $this->assertStringContainsString('tidak bisa membaca teks', $res->json('reply.reply'));
        $this->assertSame([], $res->json('reply.products'));
    }

    public function test_validasi_lampiran(): void
    {
        $this->postJson('/chatbot/lampiran', ['aksi' => 'pilih', 'nama' => 'virus.exe', 'ekstensi' => 'exe'])
            ->assertStatus(422)->assertJsonValidationErrors('ekstensi');

        $pelanggan = $this->pelanggan();
        $this->actingAs($pelanggan)
            ->post('/chatbot/lampiran', ['aksi' => 'cari', 'dokumen' => UploadedFile::fake()->create('virus.exe', 10)], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('dokumen');

        $this->actingAs($pelanggan)->postJson('/chatbot/lampiran', ['aksi' => 'cari'])->assertStatus(422)->assertJsonValidationErrors('dokumen');
        $this->postJson('/chatbot/lampiran', ['aksi' => 'hapus'])->assertStatus(422);
    }
}
