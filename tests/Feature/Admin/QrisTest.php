<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\Setting;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QrisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_admin_unggah_qris_dan_tampil_di_checkout(): void
    {
        $this->seed([CategorySeeder::class, ProductSeeder::class]);
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/qris', [
            'qris' => UploadedFile::fake()->create('qris.png', 100, 'image/png'),
        ])->assertRedirect()->assertSessionHas('success');

        $path = Setting::nilai('qris_toko');
        Storage::disk('public')->assertExists($path);
        $this->assertSame('storage/' . $path, Setting::qrisToko());

        // Ganti QRIS → file lama dihapus
        $this->actingAs($admin)->post('/admin/qris', ['qris' => UploadedFile::fake()->create('qris2.png', 100, 'image/png')]);
        Storage::disk('public')->assertMissing($path);

        // Checkout memakai QRIS dari pengaturan
        $pelanggan = $this->pelanggan();
        $this->actingAs($pelanggan)->post('/keranjang', ['product_id' => Product::where('stok', '>', 0)->value('id'), 'qty' => 1]);
        $this->actingAs($pelanggan)->get('/checkout')
            ->assertOk()
            ->assertSee('storage/' . Setting::nilai('qris_toko'))
            ->assertDontSee('QRIS toko belum dipasang');
    }

    public function test_validasi_dan_hak_akses_qris(): void
    {
        $this->actingAs($this->pelanggan())->post('/admin/qris', ['qris' => UploadedFile::fake()->create('q.png', 100, 'image/png')])
            ->assertRedirect(route('admin.login'));
        $this->assertNull(Setting::nilai('qris_toko'));

        $this->actingAs($this->admin())->post('/admin/qris', [
            'qris' => UploadedFile::fake()->create('qris.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrorsIn('qris', 'qris');
        $this->assertNull(Setting::nilai('qris_toko'));

        $this->assertNull(Setting::qrisToko());
    }
}
