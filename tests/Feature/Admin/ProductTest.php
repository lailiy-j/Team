<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, ProductSeeder::class]);
        Storage::fake('public');
    }

    private function dataProduk(array $ubah = []): array
    {
        return $ubah + [
            'nama'        => 'Map Plastik Kancing',
            'harga'       => 3500,
            'stok'        => 20,
            'category_id' => Category::where('kode', 'MA')->value('id'),
            'deskripsi'   => 'Map plastik ukuran folio.',
            'best'        => '1',
        ];
    }

    public function test_pelanggan_tidak_bisa_mengelola_produk(): void
    {
        $this->actingAs($this->pelanggan())->get('/admin/produk')->assertRedirect(route('admin.login'));
        $this->actingAs($this->pelanggan())->post('/admin/produk', $this->dataProduk())->assertRedirect(route('admin.login'));

        $this->assertDatabaseMissing('products', ['nama' => 'Map Plastik Kancing']);
    }

    public function test_daftar_produk_dengan_filter(): void
    {
        $admin = $this->admin();

        $semua = $this->actingAs($admin)->get('/admin/produk')->assertOk();
        $this->assertSame(Product::count(), $semua->viewData('halaman')->total());

        $habis = $this->actingAs($admin)->get('/admin/produk?stok=habis')->assertOk();
        $this->assertSame(['Spidol Whiteboard Hitam'], $habis->viewData('produk')->pluck('nama')->all());

        $menipis = $this->actingAs($admin)->get('/admin/produk?stok=menipis')->assertOk();
        $this->assertSame(['Kertas HVS A4 70gsm (1 rim)'], $menipis->viewData('produk')->pluck('nama')->all());
    }

    public function test_tambah_produk_dengan_foto(): void
    {
        $res = $this->actingAs($this->admin())->post('/admin/produk', $this->dataProduk([
            'foto' => UploadedFile::fake()->create('map.jpg', 100, 'image/jpeg'),
        ]));

        $res->assertRedirect(route('admin.produk'))->assertSessionHas('success');

        $p = Product::where('nama', 'Map Plastik Kancing')->firstOrFail();
        $this->assertSame('MA-001', $p->sku);
        $this->assertTrue($p->best);
        $this->assertStringStartsWith('storage/produk/', $p->gambar);
        Storage::disk('public')->assertExists(str_replace('storage/', '', $p->gambar));
    }

    public function test_edit_produk_dan_ganti_foto_menghapus_foto_lama(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/produk', $this->dataProduk(['foto' => UploadedFile::fake()->create('lama.jpg', 100, 'image/jpeg')]));
        $p = Product::where('nama', 'Map Plastik Kancing')->firstOrFail();
        $fotoLama = str_replace('storage/', '', $p->gambar);

        $this->actingAs($admin)->put("/admin/produk/{$p->id}", $this->dataProduk([
            'nama'  => 'Map Plastik Kancing Folio',
            'harga' => 4000,
            'best'  => null,
            'foto'  => UploadedFile::fake()->create('baru.jpg', 100, 'image/jpeg'),
        ]))->assertSessionHas('success');

        $p->refresh();
        $this->assertSame('Map Plastik Kancing Folio', $p->nama);
        $this->assertSame(4000, $p->harga);
        $this->assertFalse($p->best);
        $this->assertSame('MA-001', $p->sku, 'SKU tidak boleh berubah saat edit');
        Storage::disk('public')->assertMissing($fotoLama);
        Storage::disk('public')->assertExists(str_replace('storage/', '', $p->gambar));
    }

    public function test_edit_tanpa_foto_baru_mempertahankan_foto_lama(): void
    {
        $p = Product::where('slug', 'pulpen-gel-05-mm')->firstOrFail();

        $this->actingAs($this->admin())->put("/admin/produk/{$p->id}", $this->dataProduk([
            'category_id' => $p->category_id,
        ]));

        $this->assertSame('images/produk/pulpen-gel.jpeg', $p->fresh()->gambar);
    }

    public function test_validasi_input_produk(): void
    {
        $this->actingAs($this->admin())->post('/admin/produk', $this->dataProduk([
            'nama'        => '',
            'harga'       => -1,
            'category_id' => 9999,
            'foto'        => UploadedFile::fake()->create('virus.exe', 10),
        ]))->assertSessionHasErrors(['nama', 'harga', 'category_id', 'foto']);

        $this->assertDatabaseCount('products', 11);
    }

    public function test_toggle_best_seller(): void
    {
        $p = Product::where('slug', 'pensil-2b-kayu')->firstOrFail();
        $this->assertFalse($p->best);

        $this->actingAs($this->admin())
            ->patchJson("/admin/produk/{$p->id}/best", ['best' => true])
            ->assertOk()
            ->assertJson(['best' => true]);

        $this->assertTrue($p->fresh()->best);
    }
}
