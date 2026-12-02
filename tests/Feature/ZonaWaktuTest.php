<?php

namespace Tests\Feature;

use App\Models\Order;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ZonaWaktuTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_aplikasi_memakai_wib(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('Asia/Jakarta', now()->timezoneName);
    }

    public function test_jam_di_nota_dan_order_id_sesuai_wib(): void
    {
        $this->seed([CategorySeeder::class, ProductSeeder::class]);
        Storage::fake('local');

        // 2 Des 2026 jam 00.30 WIB = 1 Des 17.30 UTC → tanggal Order ID harus 2 Desember
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 0, 30, 0, 'Asia/Jakarta'));

        $pelanggan = $this->pelanggan(['whatsapp' => '081234567890']);
        $this->actingAs($pelanggan)->post('/keranjang', ['product_id' => \App\Models\Product::where('stok', '>', 0)->value('id'), 'qty' => 1]);
        $this->actingAs($pelanggan)->post('/checkout', [
            'nama' => 'Rara', 'whatsapp' => '081234567890', 'bukti' => UploadedFile::fake()->create('b.jpg', 10, 'image/jpeg'),
        ]);
        $order = Order::latest('id')->firstOrFail();
        $this->actingAs($this->admin())->postJson("/admin/pesanan/{$order->id}/verifikasi")->assertOk();

        $order->refresh();
        $this->assertStringStartsWith('AM-261202-', $order->kode);
        $this->actingAs($pelanggan)->get("/nota/{$order->id}")->assertSee('2 Des 2026, 00:30 WIB');
    }
}
