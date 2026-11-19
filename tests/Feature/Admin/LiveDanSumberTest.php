<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LiveDanSumberTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, ProductSeeder::class]);
        Storage::fake('local');
        $this->user = $this->pelanggan(['whatsapp' => '081234567890']);
    }

    private function checkout(): Order
    {
        $this->actingAs($this->user)->post('/checkout', [
            'nama' => 'Ainun', 'whatsapp' => '081234567890',
            'bukti' => UploadedFile::fake()->create('bukti.jpg', 10, 'image/jpeg'),
        ]);

        return Order::latest('id')->firstOrFail();
    }

    private function pensil(): int
    {
        return Product::where('slug', 'pensil-2b-kayu')->value('id');
    }

    // ================= SUMBER PESANAN =================

    public function test_pesanan_dari_web(): void
    {
        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $this->pensil()]);

        $this->assertSame('web', $this->checkout()->sumber);
    }

    public function test_produk_dari_chatbot_menjadikan_pesanan_chatbot(): void
    {
        $this->actingAs($this->user)->postJson('/keranjang', ['product_id' => $this->pensil(), 'qty' => 1, 'sumber' => 'chatbot'])->assertOk();

        $this->assertSame('chatbot', $this->checkout()->sumber);
    }

    public function test_cetak_dari_chatbot_menjadikan_pesanan_chatbot(): void
    {
        $this->actingAs($this->user)->post('/layanan-cetak', [
            'dokumen' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
            'jenis' => 'bw', 'ukuran' => 'A4', 'halaman' => '1-2', 'salinan' => 1, 'sumber' => 'chatbot',
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertSame('chatbot', $this->checkout()->sumber);
    }

    public function test_sumber_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->user)->postJson('/keranjang', ['product_id' => $this->pensil(), 'sumber' => 'hack'])
            ->assertUnprocessable();
    }

    public function test_dashboard_memisahkan_web_dan_chatbot(): void
    {
        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $this->pensil()]);
        $this->checkout();
        $this->actingAs($this->user)->postJson('/keranjang', ['product_id' => $this->pensil(), 'sumber' => 'chatbot']);
        $this->checkout();

        $res = $this->actingAs($this->admin())->get('/admin')->assertOk();

        $this->assertSame('1 web · 1 chatbot', $res->viewData('statistik')[0]['ket']);
        $hariIni = collect($res->viewData('grafik'))->last();
        $this->assertSame([1, 1], [$hariIni['web'], $hariIni['chatbot']]);
        $this->assertContains('Chatbot', array_column($res->viewData('pesananMasuk'), 'sumber'));
    }

    // ================= LIVE ADMIN =================

    public function test_endpoint_live_badge_dan_dashboard(): void
    {
        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $this->pensil()]);
        $this->checkout();
        $admin = $this->admin();

        $this->actingAs($admin)->getJson('/admin/live')
            ->assertOk()
            ->assertJson(['badge' => ['pesanan' => 1, 'cetak' => 0]])
            ->assertJsonMissingPath('statistik');

        $this->actingAs($admin)->getJson('/admin/live?dashboard=1')
            ->assertOk()
            ->assertJsonPath('statistik.1.nilai', '1')
            ->assertJsonCount(1, 'pesanan_masuk');
    }

    public function test_pesanan_terbaru_hanya_yang_berubah(): void
    {
        $admin = $this->admin();
        $sebelum = now()->subMinute()->toIso8601String();

        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $this->pensil()]);
        $order = $this->checkout();

        $res = $this->actingAs($admin)->getJson('/admin/pesanan/terbaru?sejak=' . urlencode($sebelum))->assertOk();
        $this->assertSame([$order->id], array_column($res->json('pesanan'), 'id'));
        $this->assertNotEmpty($res->json('sejak'));

        // Tidak ada perubahan setelah waktu itu → kosong
        $nanti = now()->addMinute()->toIso8601String();
        $this->actingAs($admin)->getJson('/admin/pesanan/terbaru?sejak=' . urlencode($nanti))->assertJsonCount(0, 'pesanan');

        $this->actingAs($admin)->getJson('/admin/pesanan/terbaru')->assertUnprocessable();
    }

    public function test_pelanggan_tidak_bisa_akses_endpoint_live(): void
    {
        $this->actingAs($this->user)->getJson('/admin/live')->assertRedirect(route('admin.login'));
        $this->actingAs($this->user)->getJson('/admin/pesanan/terbaru?sejak=2026-01-01')->assertRedirect(route('admin.login'));
    }

    public function test_halaman_memuat_skrip_live(): void
    {
        // URL ditulis lewat @json(), jadi garis miringnya di-escape
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin')->assertSee(json_encode(route('admin.live')), false)->assertSee('ADMIN_LIVE_DASHBOARD', false);
        $this->actingAs($admin)->get('/admin/pesanan')->assertSee(json_encode(route('admin.pesanan.terbaru')), false);

        auth()->logout();
        $this->get('/katalog')->assertSee(json_encode(route('stok')), false)->assertSee('data-stok-id=', false);
    }
}
