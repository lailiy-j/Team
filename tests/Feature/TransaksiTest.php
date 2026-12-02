<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\PrintJob;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransaksiTest extends TestCase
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

    private function produk(string $slug): Product
    {
        return Product::where('slug', $slug)->firstOrFail();
    }

    private function bukti(): UploadedFile
    {
        return UploadedFile::fake()->create('bukti.jpg', 200, 'image/jpeg');
    }

    private function dataCheckout(array $ubah = []): array
    {
        return $ubah + ['nama' => 'Ainun Rara', 'whatsapp' => '081234567890', 'catatan' => 'ambil sore', 'bukti' => $this->bukti()];
    }

    /** Buat pesanan lewat alur asli: masuk keranjang → checkout. */
    private function buatPesanan(int $qty = 2): Order
    {
        $pulpen = $this->produk('pulpen-gel-05-mm');
        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $pulpen->id, 'qty' => $qty, 'warna' => 'Biru']);
        $this->actingAs($this->user)->post('/checkout', $this->dataCheckout());

        return Order::latest('id')->firstOrFail();
    }

    // ================= KERANJANG =================

    public function test_tamu_harus_login_untuk_menambah_ke_keranjang(): void
    {
        $this->post('/keranjang', ['product_id' => 1])->assertRedirect(route('login'));
        $this->get('/keranjang')->assertRedirect(route('login'));
    }

    public function test_tambah_produk_dan_jumlah_digabung(): void
    {
        $p = $this->produk('pensil-2b-kayu');

        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $p->id, 'qty' => 2])->assertSessionHas('success');
        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $p->id, 'qty' => 3]);

        $this->assertSame(1, CartItem::count());
        $this->assertSame(5, CartItem::first()->qty);
        $this->assertSame(5, $this->user->jumlahKeranjang());
    }

    public function test_warna_berbeda_jadi_baris_berbeda_dan_warna_palsu_ditolak(): void
    {
        $p = $this->produk('pulpen-gel-05-mm');

        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $p->id, 'warna' => 'Hitam']);
        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $p->id, 'warna' => 'Biru']);
        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $p->id, 'warna' => 'Ungu'])->assertSessionHas('error');

        $this->assertEqualsCanonicalizing(['Hitam', 'Biru'], CartItem::pluck('warna')->all());
    }

    public function test_tidak_bisa_melebihi_stok_atau_beli_produk_habis(): void
    {
        $hvs = $this->produk('kertas-hvs-a4-70gsm-1-rim'); // stok 8
        $spidol = $this->produk('spidol-whiteboard-hitam');  // stok 0

        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $hvs->id, 'qty' => 9])->assertSessionHas('error', 'Stok Kertas HVS A4 70gsm (1 rim) hanya 8.');
        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $spidol->id])->assertSessionHas('error');

        $this->assertSame(0, CartItem::count());
    }

    public function test_ubah_jumlah_dan_hapus_lewat_fetch(): void
    {
        $p = $this->produk('pensil-2b-kayu');
        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $p->id]);
        $item = CartItem::first();

        $this->actingAs($this->user)->patchJson("/keranjang/{$item->id}", ['qty' => 4])
            ->assertOk()->assertJson(['qty' => 4, 'subtotal' => 4 * $p->harga]);

        $this->actingAs($this->user)->patchJson("/keranjang/{$item->id}", ['qty' => 999])->assertUnprocessable();

        $this->actingAs($this->user)->deleteJson("/keranjang/{$item->id}")->assertOk();
        $this->assertSame(0, CartItem::count());
    }

    public function test_tidak_bisa_mengubah_keranjang_orang_lain(): void
    {
        $p = $this->produk('pensil-2b-kayu');
        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $p->id]);
        $item = CartItem::first();

        $orangLain = $this->pelanggan();
        $this->actingAs($orangLain)->patchJson("/keranjang/{$item->id}", ['qty' => 2])->assertNotFound();
        $this->actingAs($orangLain)->deleteJson("/keranjang/{$item->id}")->assertNotFound();

        $this->assertSame(1, $item->fresh()->qty);
    }

    public function test_halaman_keranjang_menampilkan_isi_asli(): void
    {
        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $this->produk('pensil-2b-kayu')->id, 'qty' => 2]);

        $this->actingAs($this->user)->get('/keranjang')
            ->assertOk()
            ->assertSee('Pensil 2B Kayu')
            ->assertDontSee('Makalah_Biologi.pdf'); // data dummy FE sudah hilang
    }

    // ================= LAYANAN CETAK =================

    public function test_ajukan_cetak_harga_dihitung_di_server(): void
    {
        $this->actingAs($this->user)->post('/layanan-cetak', [
            'dokumen' => UploadedFile::fake()->create('Makalah.pdf', 500, 'application/pdf'),
            'jenis'   => 'bw',
            'ukuran'  => 'A4',
            'halaman' => '1-5, 8, 11-13',
            'salinan' => 2,
            'catatan' => 'dijilid',
            'harga'   => 1, // dikirim curang dari browser, harus diabaikan
        ])->assertRedirect(route('keranjang'));

        $job = PrintJob::firstOrFail();
        $this->assertSame(9, $job->jumlah_halaman);
        $this->assertSame(9 * 2 * 200, $job->harga);
        $this->assertNull($job->order_id);
        $this->assertSame('Makalah.pdf', $job->file_nama);
        Storage::disk('local')->assertExists($job->file_path);
    }

    public function test_hitung_halaman(): void
    {
        $this->assertSame(24, PrintJob::hitungHalaman('1-24'));
        $this->assertSame(9, PrintJob::hitungHalaman('1-5, 8, 11-13'));
        $this->assertSame(1, PrintJob::hitungHalaman('7'));
        $this->assertSame(5, PrintJob::hitungHalaman('5-1'));
    }

    public function test_validasi_form_cetak(): void
    {
        $this->actingAs($this->user)->post('/layanan-cetak', [
            'dokumen' => UploadedFile::fake()->create('virus.exe', 10),
            'jenis'   => 'emas',
            'ukuran'  => 'A0',
            'halaman' => 'semua dong',
            'salinan' => 0,
        ])->assertSessionHasErrors(['dokumen', 'jenis', 'ukuran', 'halaman', 'salinan']);

        $this->assertSame(0, PrintJob::count());
    }

    public function test_bayar_sekarang_dari_form_cetak_ke_checkout(): void
    {
        $this->actingAs($this->user)->post('/layanan-cetak', [
            'dokumen' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
            'jenis' => 'warna', 'ukuran' => 'A4', 'halaman' => '1', 'salinan' => 1, 'aksi' => 'bayar',
        ])->assertRedirect(route('checkout'));
    }

    public function test_hapus_cetak_dari_keranjang_menghapus_file(): void
    {
        $this->actingAs($this->user)->post('/layanan-cetak', [
            'dokumen' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
            'jenis' => 'bw', 'ukuran' => 'A4', 'halaman' => '1-3', 'salinan' => 1,
        ]);
        $job = PrintJob::firstOrFail();

        $this->actingAs($this->pelanggan())->delete("/keranjang/cetak/{$job->id}")->assertNotFound();

        $this->actingAs($this->user)->delete("/keranjang/cetak/{$job->id}");
        $this->assertSame(0, PrintJob::count());
        Storage::disk('local')->assertMissing($job->file_path);
    }

    // ================= CHECKOUT =================

    public function test_checkout_keranjang_kosong_dikembalikan(): void
    {
        $this->actingAs($this->user)->get('/checkout')->assertRedirect(route('keranjang'));
    }

    public function test_checkout_membuat_pesanan_menunggu_verifikasi(): void
    {
        $pulpen = $this->produk('pulpen-gel-05-mm');
        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $pulpen->id, 'qty' => 2, 'warna' => 'Biru']);
        $this->actingAs($this->user)->post('/layanan-cetak', [
            'dokumen' => UploadedFile::fake()->create('tugas.pdf', 10, 'application/pdf'),
            'jenis' => 'bw', 'ukuran' => 'A4', 'halaman' => '1-10', 'salinan' => 1,
        ]);

        $this->actingAs($this->user)->get('/checkout')->assertOk()->assertSee('Pulpen Gel 0.5 mm (Biru) × 2');

        // Harga produk naik setelah masuk keranjang → total harus pakai harga terbaru
        $pulpen->update(['harga' => 4000]);

        $res = $this->actingAs($this->user)->post('/checkout', $this->dataCheckout(['total' => 1]));
        $order = Order::firstOrFail();
        $res->assertRedirect(route('nota', $order));

        $this->assertSame(Order::MENUNGGU, $order->status);
        $this->assertNull($order->kode, 'Order ID belum boleh terbit sebelum diverifikasi');
        $this->assertSame(2 * 4000 + 10 * 200, $order->total);
        $this->assertSame('Pulpen Gel 0.5 mm', $order->items->first()->nama);
        $this->assertSame('Biru', $order->items->first()->warna);
        $this->assertSame(1, $order->printJobs()->count());
        Storage::disk('local')->assertExists($order->bukti_path);

        // Keranjang kosong; stok belum berkurang (baru berkurang saat admin memverifikasi)
        $this->assertSame(0, $this->user->jumlahKeranjang());
        $this->assertSame(96, $pulpen->fresh()->stok);
        $this->assertSame(280, $pulpen->fresh()->terjual);
        $this->assertSame('web', $order->sumber);
    }

    public function test_checkout_belum_verifikasi_email_ditolak(): void
    {
        $belum = $this->pelanggan(['email_verified_at' => null]);

        $this->actingAs($belum)->post('/checkout', $this->dataCheckout())->assertRedirect(route('verification.notice'));
        $this->assertSame(0, Order::count());
    }

    public function test_checkout_gagal_kalau_stok_tidak_cukup_dan_bukti_dihapus(): void
    {
        $hvs = $this->produk('kertas-hvs-a4-70gsm-1-rim');
        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $hvs->id, 'qty' => 8]);
        $hvs->update(['stok' => 3]); // stok berkurang sebelum checkout

        $this->actingAs($this->user)->post('/checkout', $this->dataCheckout())
            ->assertRedirect(route('keranjang'))->assertSessionHas('error');

        $this->assertSame(0, Order::count());
        $this->assertSame([], Storage::disk('local')->allFiles('bukti'));
    }

    public function test_validasi_checkout(): void
    {
        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $this->produk('pensil-2b-kayu')->id]);

        $this->actingAs($this->user)->post('/checkout', [
            'nama' => '', 'whatsapp' => '123', 'bukti' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors(['nama', 'whatsapp', 'bukti']);

        $this->assertSame(0, Order::count());
    }

    // ================= NOTA =================

    public function test_nota_hanya_untuk_pemilik_dan_admin(): void
    {
        $order = $this->buatPesanan();

        $this->actingAs($this->user)->get("/nota/{$order->id}")->assertOk()->assertSee('Menunggu verifikasi');
        $this->actingAs($this->admin())->get("/nota/{$order->id}")->assertOk();
        $this->actingAs($this->pelanggan())->get("/nota/{$order->id}")->assertNotFound();

        auth()->logout();
        $this->get("/nota/{$order->id}")->assertRedirect(route('login'));
    }

    public function test_bukti_pembayaran_tidak_bisa_dibuka_orang_lain(): void
    {
        $order = $this->buatPesanan();

        $this->actingAs($this->pelanggan())->get("/nota/{$order->id}/bukti")->assertNotFound();
        $this->actingAs($this->admin())->get("/admin/pesanan/{$order->id}/bukti")->assertOk();
    }

    // ================= ADMIN: VERIFIKASI =================

    public function test_verifikasi_menerbitkan_order_id_dan_mengurangi_stok(): void
    {
        $order = $this->buatPesanan(2);
        $pulpen = $this->produk('pulpen-gel-05-mm');
        $admin = $this->admin();

        $res = $this->actingAs($admin)->postJson("/admin/pesanan/{$order->id}/verifikasi")->assertOk();

        $order->refresh();
        $this->assertSame(Order::DIPROSES, $order->status);
        $this->assertSame('AM-' . now()->format('ymd') . '-0001', $order->kode);
        $this->assertSame($admin->id, $order->verified_by);
        $this->assertSame($order->kode, $res->json('pesanan.kode'));
        $this->assertSame(94, $pulpen->fresh()->stok);
        $this->assertSame(282, $pulpen->fresh()->terjual);

        // Tidak bisa diverifikasi dua kali (stok tidak berkurang lagi)
        $this->actingAs($admin)->postJson("/admin/pesanan/{$order->id}/verifikasi")->assertStatus(422);
        $this->assertSame(94, $pulpen->fresh()->stok);

        // Nota sekarang menampilkan Order ID + QR
        $this->actingAs($this->user)->get("/nota/{$order->id}")->assertSee($order->kode)->assertSee('<svg', false);
    }

    public function test_order_id_berurutan(): void
    {
        $admin = $this->admin();
        $a = $this->buatPesanan(1);
        $b = $this->buatPesanan(1);

        $this->actingAs($admin)->postJson("/admin/pesanan/{$b->id}/verifikasi");
        $this->actingAs($admin)->postJson("/admin/pesanan/{$a->id}/verifikasi");

        $this->assertStringEndsWith('-0001', $b->fresh()->kode);
        $this->assertStringEndsWith('-0002', $a->fresh()->kode);
    }

    public function test_verifikasi_ditolak_kalau_stok_sudah_habis(): void
    {
        $order = $this->buatPesanan(2);
        $this->produk('pulpen-gel-05-mm')->update(['stok' => 1]);

        $this->actingAs($this->admin())->postJson("/admin/pesanan/{$order->id}/verifikasi")->assertStatus(422);

        $this->assertSame(Order::MENUNGGU, $order->fresh()->status);
        $this->assertNull($order->fresh()->kode);
        $this->assertSame(1, $this->produk('pulpen-gel-05-mm')->stok, 'Stok tidak boleh minus');
    }

    public function test_stok_live_ikut_turun_setelah_verifikasi(): void
    {
        $hvs = $this->produk('kertas-hvs-a4-70gsm-1-rim'); // stok 8
        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $hvs->id, 'qty' => 6]);
        $this->actingAs($this->user)->post('/checkout', $this->dataCheckout());
        $order = Order::firstOrFail();

        // Belum diverifikasi → stok di web & database masih 8
        $this->getJson('/stok?id[]=' . $hvs->id)->assertExactJson([(string) $hvs->id => 8]);

        $this->actingAs($this->admin())->postJson("/admin/pesanan/{$order->id}/verifikasi")->assertOk();

        // Sudah diverifikasi → stok di database & tampilan live jadi 2
        $this->getJson('/stok?id[]=' . $hvs->id)->assertExactJson([(string) $hvs->id => 2]);
    }

    public function test_tolak_tidak_mengubah_stok(): void
    {
        $order = $this->buatPesanan(2);
        $pulpen = $this->produk('pulpen-gel-05-mm');

        $this->actingAs($this->admin())->postJson("/admin/pesanan/{$order->id}/tolak", ['alasan' => 'Bukti palsu'])->assertOk();

        $this->assertSame(96, $pulpen->fresh()->stok);
        $this->assertSame(280, $pulpen->fresh()->terjual);
        $this->actingAs($this->admin())->postJson("/admin/pesanan/{$order->id}/tolak", ['alasan' => 'lagi'])->assertStatus(422);
    }

    public function test_endpoint_stok_live(): void
    {
        $p = $this->produk('pensil-2b-kayu');
        $spidol = $this->produk('spidol-whiteboard-hitam');

        $this->getJson("/stok?id[]={$p->id}&id[]={$spidol->id}&id[]=abc")
            ->assertOk()
            ->assertExactJson([(string) $p->id => 200, (string) $spidol->id => 0]);

        $this->getJson('/stok')->assertOk()->assertExactJson([]);
    }

    public function test_tolak_wajib_alasan(): void
    {
        $order = $this->buatPesanan();
        $admin = $this->admin();

        $this->actingAs($admin)->postJson("/admin/pesanan/{$order->id}/tolak", [])->assertUnprocessable();
        $this->actingAs($admin)->postJson("/admin/pesanan/{$order->id}/tolak", ['alasan' => 'Nominal tidak sesuai'])->assertOk();

        $order->refresh();
        $this->assertSame(Order::DITOLAK, $order->status);
        $this->assertNull($order->kode);
        $this->actingAs($this->user)->get("/nota/{$order->id}")->assertSee('Pembayaran ditolak')->assertSee('Nominal tidak sesuai');
    }

    public function test_ubah_status_dikunci_sampai_diverifikasi(): void
    {
        $order = $this->buatPesanan();
        $admin = $this->admin();

        $this->actingAs($admin)->patchJson("/admin/pesanan/{$order->id}/status", ['status' => 'siap_diambil'])->assertStatus(422);

        $this->actingAs($admin)->postJson("/admin/pesanan/{$order->id}/verifikasi");
        $this->actingAs($admin)->patchJson("/admin/pesanan/{$order->id}/status", ['status' => 'siap_diambil'])->assertOk();
        $this->assertSame(Order::SIAP, $order->fresh()->status);

        $this->actingAs($admin)->patchJson("/admin/pesanan/{$order->id}/status", ['status' => 'selesai'])->assertOk();
        $this->assertNotNull($order->fresh()->selesai_at);

        $this->actingAs($admin)->patchJson("/admin/pesanan/{$order->id}/status", ['status' => 'ditolak'])->assertUnprocessable();
    }

    public function test_pelanggan_tidak_bisa_memakai_aksi_admin(): void
    {
        $order = $this->buatPesanan();

        $this->actingAs($this->user)->postJson("/admin/pesanan/{$order->id}/verifikasi")->assertRedirect(route('admin.login'));
        $this->assertSame(Order::MENUNGGU, $order->fresh()->status);
    }

    public function test_admin_melihat_daftar_pesanan_dan_unduh_file_cetak(): void
    {
        $this->actingAs($this->user)->post('/layanan-cetak', [
            'dokumen' => UploadedFile::fake()->create('Skripsi.pdf', 10, 'application/pdf'),
            'jenis' => 'bw', 'ukuran' => 'A4', 'halaman' => '1-3', 'salinan' => 1,
        ]);
        $this->actingAs($this->user)->post('/checkout', $this->dataCheckout());
        $job = PrintJob::firstOrFail();
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/pesanan')->assertOk()->assertSee('Ainun Rara');
        $this->actingAs($admin)->get("/admin/cetak/{$job->id}/unduh")->assertOk()->assertDownload('Skripsi.pdf');
        $this->actingAs($this->user)->get("/admin/cetak/{$job->id}/unduh")->assertRedirect(route('admin.login'));
    }

    // ================= AKUN PELANGGAN =================

    public function test_halaman_akun_menampilkan_pesanan_asli(): void
    {
        $order = $this->buatPesanan();
        $this->actingAs($this->admin())->postJson("/admin/pesanan/{$order->id}/verifikasi");
        $order->refresh();

        $res = $this->actingAs($this->user)->get('/akun')->assertOk()->assertSee($order->kode);

        $this->assertSame(1, $res->viewData('statistik')[2]['nilai']);
        $this->assertSame(2, $res->viewData('terbaru')['status']);
    }
}
