<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, ProductSeeder::class]);
    }

    /** Nama produk yang tampil di halaman, berurutan. */
    private function namaProduk($response): array
    {
        return $response->viewData('produk')->pluck('nama')->all();
    }

    public function test_beranda_menampilkan_4_best_seller_dari_database(): void
    {
        $res = $this->get('/')->assertOk();

        $this->assertCount(4, $res->viewData('bestSeller'));
        $this->assertTrue($res->viewData('bestSeller')->every(fn ($p) => Product::where('slug', $p['slug'])->value('best')));
    }

    public function test_katalog_menampilkan_semua_produk(): void
    {
        $res = $this->get('/katalog')->assertOk();

        $this->assertSame(Product::count(), $res->viewData('produk')->total());
    }

    public function test_filter_kategori(): void
    {
        $res = $this->get('/katalog?kategori[]=' . urlencode('Buku & Kertas'))->assertOk();

        $this->assertSame(3, $res->viewData('produk')->total());
        $this->assertTrue($res->viewData('kategori')->firstWhere('nama', 'Buku & Kertas')['cek']);
    }

    public function test_filter_rentang_harga(): void
    {
        $res = $this->get('/katalog?harga_min=3000&harga_max=6000')->assertOk();

        foreach ($res->viewData('produk') as $p) {
            $this->assertGreaterThanOrEqual(3000, $p['harga']);
            $this->assertLessThanOrEqual(6000, $p['harga']);
        }
    }

    public function test_filter_stok_tersedia_menyembunyikan_stok_habis(): void
    {
        $res = $this->get('/katalog?stok_tersedia=1')->assertOk();

        $this->assertNotContains('Spidol Whiteboard Hitam', $this->namaProduk($res));
    }

    public function test_pencarian_tidak_peka_huruf_besar(): void
    {
        $res = $this->get('/katalog?cari=PENSIL')->assertOk();

        $this->assertContains('Pensil 2B Kayu', $this->namaProduk($res));
        $this->assertNotContains('Pulpen Gel 0.5 mm', $this->namaProduk($res));
    }

    public function test_urutan_harga_termurah_dan_termahal(): void
    {
        $termurah = $this->get('/katalog?urut=termurah')->viewData('produk')->pluck('harga')->all();
        $termahal = $this->get('/katalog?urut=termahal')->viewData('produk')->pluck('harga')->all();

        $this->assertSame($termurah, collect($termurah)->sort()->values()->all());
        $this->assertSame($termahal, collect($termahal)->sortDesc()->values()->all());
    }

    public function test_pagination_12_per_halaman(): void
    {
        $kategori = Category::where('kode', 'AM')->value('id');
        for ($i = 1; $i <= 15; $i++) {
            Product::create(['category_id' => $kategori, 'nama' => "Produk Uji $i", 'harga' => 1000]);
        }

        $res = $this->get('/katalog')->assertOk();

        $this->assertCount(12, $res->viewData('produk'));
        $this->assertSame(3, $res->viewData('produk')->lastPage());
    }

    public function test_detail_produk_berdasarkan_slug(): void
    {
        $res = $this->get('/katalog/pulpen-gel-05-mm')->assertOk();

        $this->assertSame('Pulpen Gel 0.5 mm', $res->viewData('produk')['nama']);
        $this->assertCount(4, $res->viewData('terkait'));
        $res->assertSee('Warna:');
    }

    public function test_detail_produk_tanpa_warna_dan_stok_habis_tidak_error(): void
    {
        $this->get('/katalog/spidol-whiteboard-hitam')
            ->assertOk()
            ->assertSee('Stok habis')
            ->assertDontSee('Warna:');
    }

    public function test_slug_tidak_ada_404(): void
    {
        $this->get('/katalog/tidak-ada')->assertNotFound();
    }
}
