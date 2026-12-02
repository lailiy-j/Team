<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductModelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
    }

    private function kategori(string $kode): int
    {
        return Category::where('kode', $kode)->value('id');
    }

    public function test_sku_dibuat_otomatis_berurutan_per_kategori(): void
    {
        $a = Product::create(['category_id' => $this->kategori('AT'), 'nama' => 'Pulpen A', 'harga' => 1000]);
        $b = Product::create(['category_id' => $this->kategori('AT'), 'nama' => 'Pulpen B', 'harga' => 1000]);
        $c = Product::create(['category_id' => $this->kategori('BK'), 'nama' => 'Buku A', 'harga' => 1000]);

        $this->assertSame('AT-001', $a->sku);
        $this->assertSame('AT-002', $b->sku);
        $this->assertSame('BK-001', $c->sku);
    }

    public function test_slug_unik_walaupun_nama_sama(): void
    {
        $a = Product::create(['category_id' => $this->kategori('AT'), 'nama' => 'Pulpen Gel 0.5 mm', 'harga' => 1000]);
        $b = Product::create(['category_id' => $this->kategori('AT'), 'nama' => 'Pulpen Gel 0.5 mm', 'harga' => 1000]);

        $this->assertSame('pulpen-gel-05-mm', $a->slug);
        $this->assertSame('pulpen-gel-05-mm-2', $b->slug);
    }

    public function test_sku_dan_slug_tidak_bisa_diisi_dari_form(): void
    {
        $p = Product::create([
            'category_id' => $this->kategori('AT'), 'nama' => 'Pulpen', 'harga' => 1000,
            'sku' => 'HACK-999', 'slug' => 'hack',
        ]);

        $this->assertSame('AT-001', $p->sku);
        $this->assertSame('pulpen', $p->slug);
    }

    public function test_label_terjual(): void
    {
        $p = new Product(['terjual' => 283]);
        $this->assertSame('280+', $p->terjual_label);

        $p->terjual = 7;
        $this->assertSame('7', $p->terjual_label);
    }

    public function test_kategori_yang_masih_punya_produk_tidak_bisa_dihapus(): void
    {
        Product::create(['category_id' => $this->kategori('AT'), 'nama' => 'Pulpen', 'harga' => 1000]);

        $this->expectException(\Illuminate\Database\QueryException::class);
        Category::find($this->kategori('AT'))->delete();
    }
}
