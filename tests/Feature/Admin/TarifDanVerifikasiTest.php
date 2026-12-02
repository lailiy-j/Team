<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\PrintJob;
use App\Models\Product;
use App\Models\Setting;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TarifDanVerifikasiTest extends TestCase
{
    use RefreshDatabase;

    // ================= TARIF CETAK =================

    public function test_halaman_tarif_menampilkan_tarif_sekarang(): void
    {
        $this->actingAs($this->admin())->get('/admin/tarif-cetak')
            ->assertOk()
            ->assertSee('name="bw"', false)
            ->assertSee('value="200"', false)
            ->assertSee('value="1000"', false);
    }

    public function test_admin_mengubah_tarif_dan_dipakai_layanan_cetak(): void
    {
        Storage::fake('local');

        $this->actingAs($this->admin())->put('/admin/tarif-cetak', ['bw' => 300, 'warna' => 1500])
            ->assertRedirect()->assertSessionHas('success');

        $this->assertSame(['bw' => 300, 'warna' => 1500], Setting::tarifCetak());

        // Form cetak & chatbot memakai tarif baru
        $this->get('/layanan-cetak')->assertSee('Rp300/hal')->assertSee('Rp1.500/hal');

        $this->actingAs($this->pelanggan())->post('/layanan-cetak', [
            'dokumen' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
            'jenis' => 'warna', 'ukuran' => 'A4', 'halaman' => '1-4', 'salinan' => 1,
        ]);
        $this->assertSame(4 * 1500, PrintJob::firstOrFail()->harga);
    }

    public function test_validasi_tarif(): void
    {
        $this->actingAs($this->admin())->put('/admin/tarif-cetak', ['bw' => -5, 'warna' => 'mahal'])
            ->assertSessionHasErrors(['bw', 'warna']);

        $this->assertSame(['bw' => 200, 'warna' => 1000], Setting::tarifCetak());
    }

    public function test_pelanggan_tidak_bisa_mengubah_tarif(): void
    {
        $this->actingAs($this->pelanggan())->put('/admin/tarif-cetak', ['bw' => 1, 'warna' => 1])
            ->assertRedirect(route('admin.login'));

        $this->assertSame(200, Setting::tarifCetak()['bw']);
    }

    public function test_menu_tarif_ada_di_sidebar(): void
    {
        $this->actingAs($this->admin())->get('/admin')
            ->assertSee('Tarif &amp; QRIS', false)->assertSee(route('admin.tarif'), false)
            ->assertSee(route('admin.kategori'), false);
    }

    // ================= LABEL VERIFIKASI EMAIL =================

    public function test_label_verifikasi_di_halaman_akun(): void
    {
        $this->actingAs($this->pelanggan())->get('/akun')->assertSee('✓ Email terverifikasi');
        $this->actingAs($this->pelanggan(['email_verified_at' => null]))->get('/akun')->assertSee('⚠ Belum diverifikasi');
    }

    public function test_status_verifikasi_pelanggan_terlihat_admin(): void
    {
        $this->seed([CategorySeeder::class, ProductSeeder::class]);
        Storage::fake('local');
        $user = $this->pelanggan(['email' => 'budi@gmail.com']);

        $this->actingAs($user)->post('/keranjang', ['product_id' => Product::where('slug', 'pensil-2b-kayu')->value('id')]);
        $this->actingAs($user)->post('/checkout', [
            'nama' => 'Budi', 'whatsapp' => '081234567890',
            'bukti' => UploadedFile::fake()->create('bukti.jpg', 10, 'image/jpeg'),
        ]);
        $order = Order::firstOrFail();
        $admin = $this->admin();

        $data = $this->actingAs($admin)->get('/admin/pesanan')->viewData('pesanan')->first();
        $this->assertSame('budi@gmail.com', $data['email']);
        $this->assertTrue($data['email_terverifikasi']);

        // Respons aksi admin juga membawa status verifikasi
        $this->actingAs($admin)->postJson("/admin/pesanan/{$order->id}/verifikasi")
            ->assertJsonPath('pesanan.email_terverifikasi', true);
    }
}
