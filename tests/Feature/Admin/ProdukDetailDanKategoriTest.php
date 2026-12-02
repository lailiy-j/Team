<?php

namespace Tests\Feature\Admin;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProdukDetailDanKategoriTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, ProductSeeder::class]);
        Storage::fake('public');
        Storage::fake('local');
    }

    private function foto(string $nama = 'foto.jpg'): UploadedFile
    {
        return UploadedFile::fake()->create($nama, 100, 'image/jpeg');
    }

    private function dataProduk(array $ubah = []): array
    {
        return $ubah + [
            'nama'        => 'Spidol Warna 6 Set',
            'harga'       => 15000,
            'stok'        => 30,
            'satuan'      => 'set',
            'category_id' => Category::where('kode', 'GS')->value('id'),
            'deskripsi'   => 'Spidol warna isi 6.',
            'warna'       => [
                ['nama' => 'Merah', 'kode' => '#B91C1C'],
                ['nama' => '', 'kode' => '#000000'], // baris kosong diabaikan
                ['nama' => 'Biru', 'kode' => '#1d4ed8'],
            ],
            'spesifikasi' => [
                ['label' => 'Merek', 'nilai' => 'Snowman'],
                ['label' => '', 'nilai' => ''],
                ['label' => 'Isi', 'nilai' => '6 warna'],
            ],
        ];
    }

    // ================= PRODUK: WARNA, SPESIFIKASI, SATUAN =================

    public function test_simpan_warna_spesifikasi_dan_satuan(): void
    {
        $this->actingAs($this->admin())->post('/admin/produk', $this->dataProduk())->assertSessionHas('success');

        $p = Product::where('nama', 'Spidol Warna 6 Set')->firstOrFail();
        $this->assertSame('set', $p->satuan);
        $this->assertSame([['nama' => 'Merah', 'kode' => '#b91c1c'], ['nama' => 'Biru', 'kode' => '#1d4ed8']], $p->warna);
        $this->assertSame(['Merek' => 'Snowman', 'Isi' => '6 warna'], $p->spesifikasi);

        // Tampil di halaman detail, dan warna bisa dipilih saat masuk keranjang
        $this->get('/katalog/' . $p->slug)->assertSee('Snowman')->assertSee('Merah');
        $pelanggan = $this->pelanggan();
        $this->actingAs($pelanggan)->post('/keranjang', ['product_id' => $p->id, 'qty' => 1, 'warna' => 'Biru']);
        $this->assertSame('Biru', CartItem::where('user_id', $pelanggan->id)->value('warna'));
    }

    public function test_hapus_semua_warna_dan_spesifikasi(): void
    {
        $p = Product::where('slug', 'pulpen-gel-05-mm')->firstOrFail();
        $this->assertNotEmpty($p->warna);

        $this->actingAs($this->admin())->put("/admin/produk/{$p->id}", $this->dataProduk([
            'nama' => $p->nama, 'category_id' => $p->category_id, 'warna' => [], 'spesifikasi' => [], 'satuan' => '',
        ]))->assertSessionHas('success');

        $p->refresh();
        $this->assertNull($p->warna);
        $this->assertNull($p->spesifikasi);
        $this->assertSame('pcs', $p->satuan);
    }

    public function test_validasi_warna_dan_spesifikasi(): void
    {
        $this->actingAs($this->admin())->post('/admin/produk', $this->dataProduk([
            'warna' => [['nama' => 'Merah', 'kode' => 'merah'], ['nama' => 'merah', 'kode' => '#ffffff']],
            'spesifikasi' => [['label' => 'Merek', 'nilai' => '']],
        ]))->assertSessionHasErrors(['warna.0.kode', 'warna.1.nama', 'spesifikasi.0.nilai']);

        $this->assertDatabaseMissing('products', ['nama' => 'Spidol Warna 6 Set']);
    }

    public function test_checkout_menolak_warna_yang_sudah_dihapus_admin(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/produk', $this->dataProduk());
        $p = Product::where('nama', 'Spidol Warna 6 Set')->firstOrFail();

        $pembeli = $this->pelanggan(['whatsapp' => '081234567890']);
        $this->actingAs($pembeli)->post('/keranjang', ['product_id' => $p->id, 'qty' => 1, 'warna' => 'Merah']);
        $checkout = fn () => $this->actingAs($pembeli)->post('/checkout', [
            'nama' => 'Rara', 'whatsapp' => '081234567890', 'bukti' => $this->foto('bukti.jpg'),
        ]);

        // Admin menghapus warna Merah → checkout ditolak, keranjang tetap
        $this->actingAs($admin)->put("/admin/produk/{$p->id}", $this->dataProduk(['warna' => [['nama' => 'Biru', 'kode' => '#1d4ed8']]]));
        $checkout()->assertRedirect(route('keranjang'))->assertSessionHas('error', fn ($e) => str_contains($e, 'Warna Merah'));
        $this->assertSame(0, Order::count());
        $this->assertSame(1, CartItem::where('user_id', $pembeli->id)->count());

        // Produk tidak lagi punya varian warna → checkout jalan, warna dikosongkan di nota
        $this->actingAs($admin)->put("/admin/produk/{$p->id}", $this->dataProduk(['warna' => []]));
        $checkout()->assertRedirect();
        $this->assertNull(Order::firstOrFail()->items()->value('warna'));
    }

    // ================= PRODUK: FOTO TAMBAHAN =================

    public function test_foto_tambahan_maksimal_tiga_dan_bisa_dihapus(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/produk', $this->dataProduk([
            'foto'          => $this->foto('utama.jpg'),
            'foto_tambahan' => [$this->foto('a.jpg'), $this->foto('b.jpg')],
        ]))->assertSessionHas('success');

        $p = Product::where('nama', 'Spidol Warna 6 Set')->firstOrFail();
        $this->assertCount(2, $p->images);
        $this->assertSame([1, 2], $p->images->pluck('urutan')->all());

        // 2 lama + 2 baru = 4 → ditolak
        $this->actingAs($admin)->put("/admin/produk/{$p->id}", $this->dataProduk([
            'foto_tambahan' => [$this->foto('c.jpg'), $this->foto('d.jpg')],
        ]))->assertSessionHasErrors('foto_tambahan');
        $this->assertCount(2, $p->fresh()->images);

        // Hapus 1 lama + tambah 2 baru = 3 → boleh, file lama ikut terhapus
        $dihapus = $p->images->first();
        $this->actingAs($admin)->put("/admin/produk/{$p->id}", $this->dataProduk([
            'hapus_foto'    => [$dihapus->id],
            'foto_tambahan' => [$this->foto('c.jpg'), $this->foto('d.jpg')],
        ]))->assertSessionHas('success');

        $p->refresh();
        $this->assertCount(3, $p->images);
        Storage::disk('public')->assertMissing(str_replace('storage/', '', $dihapus->path));

        // Halaman detail menampilkan foto utama + 3 tambahan
        $foto = $this->get('/katalog/' . $p->slug)->viewData('produk')['foto'];
        $this->assertCount(4, $foto);
    }

    public function test_tidak_bisa_menghapus_foto_produk_lain(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/produk', $this->dataProduk(['foto_tambahan' => [$this->foto()]]));
        $a = Product::where('nama', 'Spidol Warna 6 Set')->firstOrFail();
        $b = Product::where('slug', 'pensil-2b-kayu')->firstOrFail();

        $this->actingAs($admin)->put("/admin/produk/{$b->id}", $this->dataProduk([
            'nama' => $b->nama, 'hapus_foto' => [$a->images->first()->id],
        ]))->assertSessionHas('success');

        $this->assertCount(1, $a->fresh()->images);
    }

    // ================= PRODUK: HAPUS =================

    public function test_hapus_produk_nota_lama_tetap_utuh(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/produk', $this->dataProduk([
            'foto' => $this->foto('utama.jpg'), 'foto_tambahan' => [$this->foto('a.jpg')],
        ]));
        $p = Product::where('nama', 'Spidol Warna 6 Set')->firstOrFail();
        $fotoUtama = str_replace('storage/', '', $p->gambar);

        // Pelanggan sudah pernah memesan + masih ada di keranjang orang lain
        $pembeli = $this->pelanggan(['whatsapp' => '081234567890']);
        $this->actingAs($pembeli)->post('/keranjang', ['product_id' => $p->id, 'qty' => 2, 'warna' => 'Merah']);
        $this->actingAs($pembeli)->post('/checkout', [
            'nama' => 'Rara', 'whatsapp' => '081234567890', 'bukti' => $this->foto('bukti.jpg'),
        ]);
        $order = Order::latest('id')->firstOrFail();
        $lain = $this->pelanggan();
        $this->actingAs($lain)->post('/keranjang', ['product_id' => $p->id, 'qty' => 1, 'warna' => 'Biru']);

        $this->actingAs($admin)->delete("/admin/produk/{$p->id}")
            ->assertRedirect(route('admin.produk'))->assertSessionHas('success');

        $this->assertDatabaseMissing('products', ['id' => $p->id]);
        $this->assertDatabaseMissing('product_images', ['product_id' => $p->id]);
        $this->assertSame(0, CartItem::where('user_id', $lain->id)->count());
        Storage::disk('public')->assertMissing($fotoUtama);

        // Nota & verifikasi pesanan lama tetap jalan
        $this->actingAs($pembeli)->get("/nota/{$order->id}")->assertOk()->assertSee('Spidol Warna 6 Set');
        $this->actingAs($admin)->postJson("/admin/pesanan/{$order->id}/verifikasi")->assertOk();
    }

    public function test_pelanggan_tidak_bisa_menghapus_produk(): void
    {
        $p = Product::first();
        $this->actingAs($this->pelanggan())->delete("/admin/produk/{$p->id}")->assertRedirect(route('admin.login'));
        $this->assertDatabaseHas('products', ['id' => $p->id]);
    }

    // ================= KATEGORI =================

    public function test_kelola_kategori(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/kategori')->assertOk()->assertSee('Alat Tulis');

        $this->actingAs($admin)->post('/admin/kategori', [
            'nama' => 'Kemasan & Kado', 'kode' => 'kk', 'keywords' => 'Kado, bungkus kado ,KADO, pita',
        ])->assertRedirect(route('admin.kategori'));

        $k = Category::where('nama', 'Kemasan & Kado')->firstOrFail();
        $this->assertSame('KK', $k->kode);
        $this->assertSame('kemasan-kado', $k->slug);
        $this->assertSame('kado,bungkus kado,pita', $k->keywords);

        // Produk baru di kategori ini memakai kode sebagai awalan SKU
        $this->actingAs($admin)->post('/admin/produk', $this->dataProduk(['nama' => 'Kertas Kado', 'category_id' => $k->id]));
        $this->assertSame('KK-001', Product::where('nama', 'Kertas Kado')->value('sku'));

        // Ganti nama & kata kunci boleh; ganti kode ditolak karena sudah ada produk
        $this->actingAs($admin)->put("/admin/kategori/{$k->id}", ['nama' => 'Kado', 'kode' => 'KK', 'keywords' => 'kado'])
            ->assertSessionHas('success');
        $this->assertSame('kado', $k->fresh()->slug);

        $this->actingAs($admin)->put("/admin/kategori/{$k->id}", ['nama' => 'Kado', 'kode' => 'KD'])
            ->assertSessionHasErrors('kode');
        $this->assertSame('KK', $k->fresh()->kode);
    }

    public function test_validasi_dan_hapus_kategori(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/kategori', ['nama' => 'Alat Tulis', 'kode' => 'AT'])
            ->assertSessionHasErrors(['nama', 'kode']);
        $this->actingAs($admin)->post('/admin/kategori', ['nama' => 'Baru', 'kode' => 'A1'])
            ->assertSessionHasErrors('kode');

        // Masih punya produk → tidak bisa dihapus
        $at = Category::where('kode', 'AT')->firstOrFail();
        $this->actingAs($admin)->delete("/admin/kategori/{$at->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $at->id]);

        // Kosong → bisa dihapus
        $this->actingAs($admin)->post('/admin/kategori', ['nama' => 'Kosong', 'kode' => 'KS']);
        $kosong = Category::where('kode', 'KS')->firstOrFail();
        $this->actingAs($admin)->delete("/admin/kategori/{$kosong->id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('categories', ['id' => $kosong->id]);

        $this->actingAs($this->pelanggan())->post('/admin/kategori', ['nama' => 'X', 'kode' => 'XX'])
            ->assertRedirect(route('admin.login'));
    }

    public function test_ubah_kategori_menyegarkan_cache_chatbot(): void
    {
        Cache::put('chatbot.categories', 'lama', 600);

        $this->actingAs($this->admin())->post('/admin/kategori', ['nama' => 'Baru', 'kode' => 'BR']);

        $this->assertFalse(Cache::has('chatbot.categories'));
    }
}
