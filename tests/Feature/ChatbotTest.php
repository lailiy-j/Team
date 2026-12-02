<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\PrintJob;
use App\Models\Product;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Integrasi chatbot (buatan tim AI) dengan tabel & endpoint BE.
 * LLM tidak pernah dipanggil sungguhan: API key dikosongkan atau Http di-fake.
 */
class ChatbotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, ProductSeeder::class]);
        config(['chatbot.llm.key' => null]);
    }

    private function kirim(string $pesan, array $cookie = [])
    {
        $req = $this;
        foreach ($cookie as $k => $v) {
            $req = $req->withCookie($k, $v);
        }

        return $req->postJson('/chatbot/message', ['message' => $pesan])->assertOk();
    }

    public function test_halaman_tanya_ai_dan_sapaan_awal(): void
    {
        $this->get('/tanya-ai')->assertOk()->assertSee('id="chatbot"', false);

        $this->getJson('/chatbot/history')
            ->assertOk()
            ->assertJsonPath('messages', [])
            ->assertJsonPath('greeting.quick_replies.0.label', 'Rekomendasi Termurah');
    }

    public function test_rekomendasi_termurah_dari_tabel_produk_kita(): void
    {
        $res = $this->kirim('pulpen yang murah dong');

        $produk = $res->json('reply.products');
        $this->assertNotEmpty($produk);
        $this->assertSame('rule', $res->json('reply.source'));

        // Hanya kategori Alat Tulis, stok > 0, urut harga naik
        $harga = array_column($produk, 'price');
        $this->assertSame($harga, collect($harga)->sort()->values()->all());
        foreach ($produk as $p) {
            $this->assertSame('Alat Tulis', $p['category']);
            $this->assertGreaterThan(0, $p['stock']);
        }
        $this->assertNotContains('Spidol Whiteboard Hitam', array_column($produk, 'name'), 'Produk stok 0 tidak boleh direkomendasikan');
    }

    public function test_best_seller_mendahulukan_tanda_admin(): void
    {
        $produk = $this->kirim('produk best seller')->json('reply.products');

        $best = Product::where('best', true)->pluck('nama')->all();
        $this->assertContains($produk[0]['name'], $best);
        $this->assertStringContainsString('/katalog/', $produk[0]['url']);
    }

    public function test_cetak_di_chat_wajib_login(): void
    {
        $tamu = $this->kirim('saya mau cetak dokumen');
        $this->assertNull($tamu->json('reply.form'));
        $this->assertStringContainsString('/login', $tamu->json('reply.action.url'));

        $login = $this->actingAs($this->pelanggan())->postJson('/chatbot/message', ['message' => 'saya mau cetak dokumen']);
        $form = $login->json('reply.form');

        $this->assertSame('print', $form['type']);
        $this->assertStringEndsWith('/layanan-cetak', $form['submit_url']);
        $this->assertSame(['bw', 'warna'], array_column($form['rates'], 'id'));
        $this->assertSame(200, $form['rates'][0]['price_per_page']);
        $this->assertSame(['A4', 'F4 / Folio', 'A3'], $form['sizes']);
    }

    public function test_tanpa_api_key_pertanyaan_bebas_dapat_jawaban_cadangan(): void
    {
        $res = $this->kirim('siapa presiden indonesia?');

        $this->assertSame('fallback', $res->json('reply.source'));
        $this->assertNotEmpty($res->json('reply.quick_replies'));
    }

    public function test_jawaban_llm_hanya_menampilkan_produk_yang_ada(): void
    {
        config(['chatbot.llm.key' => 'kunci-uji']);
        $stabilo = Product::where('slug', 'stabilo-highlighter-kuning')->firstOrFail();

        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => json_encode([
            'reply'       => 'Ada, ini stabilo kuning yang tersedia.',
            'product_ids' => [$stabilo->id, 99999], // 99999 tidak ada → harus dibuang
        ])]]]])]);

        $res = $this->kirim('ada stabilo warna kuning?');

        $this->assertSame('llm', $res->json('reply.source'));
        $this->assertSame([$stabilo->id], array_column($res->json('reply.products'), 'id'));

        // Prompt berisi katalog dari tabel kita, tanpa data pribadi
        Http::assertSent(fn ($req) => str_contains(json_encode($req->data()), 'Stabilo Highlighter Kuning'));
    }

    public function test_llm_error_tetap_dijawab(): void
    {
        config(['chatbot.llm.key' => 'kunci-uji']);
        Http::fake(['*' => Http::response('server error', 500)]);

        // Catatan: "merah" sengaja tidak dipakai, IntentMatcher menganggapnya salah ketik dari "murah"
        $this->assertSame('fallback', $this->kirim('ada stabilo kuning?')->json('reply.source'));
    }

    public function test_riwayat_percakapan_tersimpan(): void
    {
        $res = $this->kirim('pulpen yang murah');
        $token = $res->getCookie('chat_session')->getValue();

        // getJson() hanya mengirim cookie kalau withCredentials()
        $riwayat = $this->withCredentials()->withCookie('chat_session', $token)->getJson('/chatbot/history')->assertOk();

        $this->assertSame(['user', 'bot'], array_column($riwayat->json('messages'), 'sender'));
        $this->assertNotEmpty($riwayat->json('messages.1.products'));
    }

    public function test_tambah_ke_keranjang_dari_chat(): void
    {
        $pensil = Product::where('slug', 'pensil-2b-kayu')->firstOrFail();

        $this->postJson('/keranjang', ['product_id' => $pensil->id, 'qty' => 1])->assertUnauthorized();

        $user = $this->pelanggan();
        $this->actingAs($user)->postJson('/keranjang', ['product_id' => $pensil->id, 'qty' => 1])
            ->assertOk()->assertJson(['jumlah' => 1]);

        $spidol = Product::where('slug', 'spidol-whiteboard-hitam')->firstOrFail();
        $this->actingAs($user)->postJson('/keranjang', ['product_id' => $spidol->id, 'qty' => 1])
            ->assertUnprocessable()->assertJsonStructure(['message']);

        $this->assertSame(1, CartItem::count());
    }

    public function test_kirim_form_cetak_dari_chat(): void
    {
        Storage::fake('local');

        $this->post('/layanan-cetak', [], ['Accept' => 'application/json'])->assertUnauthorized();

        $this->actingAs($this->pelanggan())->post('/layanan-cetak', [
            'dokumen' => UploadedFile::fake()->create('tugas.pdf', 50, 'application/pdf'),
            'jenis'   => 'warna',
            'ukuran'  => 'A4',
            'halaman' => '1-5',
            'salinan' => 2,
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJson(['estimated_cost' => 5 * 2 * 1000]);

        $this->assertSame(1, PrintJob::count());

        $this->actingAs($this->pelanggan())->post('/layanan-cetak', [
            'jenis' => 'warna', 'ukuran' => 'A4', 'halaman' => 'semua', 'salinan' => 1,
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors(['dokumen', 'halaman']);
    }
}
