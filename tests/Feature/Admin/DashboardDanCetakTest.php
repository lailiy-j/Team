<?php

namespace Tests\Feature\Admin;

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

class DashboardDanCetakTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, ProductSeeder::class]);
        Storage::fake('local');
        $this->admin = $this->admin(['name' => 'Admin Abadi Makmur']);
        $this->user = $this->pelanggan(['whatsapp' => '081234567890']);
    }

    /** Pesanan lewat alur asli; $cetak = jumlah file cetak, $produk = ikut beli pensil. */
    private function pesanan(int $cetak = 1, bool $produk = false, bool $verifikasi = true): Order
    {
        if ($produk) {
            $this->actingAs($this->user)->post('/keranjang', ['product_id' => Product::where('slug', 'pensil-2b-kayu')->value('id')]);
        }
        for ($i = 1; $i <= $cetak; $i++) {
            $this->actingAs($this->user)->post('/layanan-cetak', [
                'dokumen' => UploadedFile::fake()->create("file{$i}.pdf", 100, 'application/pdf'),
                'jenis' => 'bw', 'ukuran' => 'A4', 'halaman' => '1-4', 'salinan' => 1, 'catatan' => 'jilid',
            ]);
        }
        $this->actingAs($this->user)->post('/checkout', [
            'nama' => 'Ainun Rara', 'whatsapp' => '081234567890',
            'bukti' => UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'),
        ]);
        $order = Order::latest('id')->firstOrFail();

        if ($verifikasi) {
            $this->actingAs($this->admin)->postJson("/admin/pesanan/{$order->id}/verifikasi")->assertOk();
        }

        return $order->fresh();
    }

    private function pindahCetak(PrintJob $job, string $status, ?string $kode = null)
    {
        return $this->actingAs($this->admin)->patchJson("/admin/pesanan-cetak/{$job->id}", array_filter(['status' => $status, 'kode' => $kode]));
    }

    // ================= DASHBOARD =================

    public function test_dashboard_memakai_data_asli(): void
    {
        $this->pesanan(1, true);                  // terverifikasi hari ini
        $this->pesanan(1, false, false);          // masih menunggu

        $res = $this->actingAs($this->admin)->get('/admin')->assertOk()
            ->assertSee('Admin Abadi Makmur')
            ->assertDontSee('AM-241020-0187'); // data dummy FE sudah hilang

        $stat = collect($res->viewData('statistik'))->pluck('nilai', 'label');
        $this->assertSame('2', $stat['Pesanan hari ini']);
        $this->assertSame('1', $stat['Menunggu verifikasi']);
        $this->assertSame('Rp' . number_format(3000 + 4 * 200, 0, ',', '.'), $stat['Pendapatan hari ini']);

        $grafik = $res->viewData('grafik');
        $this->assertCount(7, $grafik);
        $this->assertSame(2, end($grafik)['web']); // hari ini
        $this->assertCount(2, $res->viewData('pesananMasuk'));
    }

    public function test_dashboard_kosong_tidak_error(): void
    {
        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('Belum ada pesanan masuk.');
    }

    public function test_cek_order_id(): void
    {
        $order = $this->pesanan();
        $this->actingAs($this->admin)->patchJson("/admin/pesanan/{$order->id}/status", ['status' => 'siap_diambil']);

        $this->actingAs($this->admin)->getJson('/admin/cek-order/' . strtolower($order->kode))
            ->assertOk()
            ->assertJson(['ditemukan' => true, 'id' => $order->id, 'siap' => true, 'status' => 'Siap Diambil']);

        $this->actingAs($this->admin)->getJson('/admin/cek-order/AM-000000-9999')->assertNotFound();

        // Tandai selesai diambil
        $this->actingAs($this->admin)->patchJson("/admin/pesanan/{$order->id}/status", ['status' => 'selesai'])->assertOk();
        $this->actingAs($this->admin)->getJson("/admin/cek-order/{$order->kode}")->assertJson(['siap' => false, 'status' => 'Selesai']);
    }

    public function test_pelanggan_tidak_bisa_cek_order(): void
    {
        $order = $this->pesanan();

        $this->actingAs($this->user)->getJson("/admin/cek-order/{$order->kode}")->assertRedirect(route('admin.login'));
    }

    // ================= KANBAN CETAK =================

    public function test_hanya_pesanan_terverifikasi_masuk_antrian(): void
    {
        $lunas = $this->pesanan();
        $this->pesanan(1, false, false); // belum dibayar/diverifikasi

        $antrian = $this->actingAs($this->admin)->get('/admin/pesanan-cetak')->assertOk()->viewData('antrian');

        $this->assertCount(1, $antrian);
        $this->assertSame($lunas->kode, $antrian[0]['kode']);
        $this->assertSame('baru', $antrian[0]['kolom']);
        $this->assertStringContainsString('/admin/cetak/', $antrian[0]['url']);
    }

    public function test_alur_kanban_sampai_diambil(): void
    {
        $order = $this->pesanan(2);
        [$a, $b] = $order->printJobs()->orderBy('id')->get()->all();

        $this->pindahCetak($a, 'dicetak')->assertOk();
        $this->pindahCetak($a, 'siap')->assertOk();
        $this->assertSame(Order::DIPROSES, $order->fresh()->status, 'Belum semua file siap');

        $this->pindahCetak($b, 'dicetak');
        $this->pindahCetak($b, 'siap')->assertOk();
        $this->assertSame(Order::SIAP, $order->fresh()->status, 'Semua file siap → pesanan Siap Diambil');

        // Order ID salah ditolak
        $this->pindahCetak($a, 'selesai', 'AM-000000-0000')->assertStatus(422);
        $this->assertSame(Order::SIAP, $order->fresh()->status);

        $res = $this->pindahCetak($a, 'selesai', strtolower($order->kode))->assertOk();
        $this->assertSame($order->id, $res->json('pesanan_selesai'));

        $order->refresh();
        $this->assertSame(Order::SELESAI, $order->status);
        $this->assertNotNull($order->selesai_at);
        $this->assertSame(['selesai', 'selesai'], $order->printJobs()->pluck('status_cetak')->all());
        $this->assertCount(0, $this->actingAs($this->admin)->get('/admin/pesanan-cetak')->viewData('antrian'));
    }

    public function test_status_cetak_tidak_bisa_melompat_atau_mundur(): void
    {
        $job = $this->pesanan()->printJobs()->firstOrFail();

        $this->pindahCetak($job, 'siap')->assertStatus(422);
        $this->pindahCetak($job, 'selesai')->assertStatus(422);

        $this->pindahCetak($job, 'dicetak')->assertOk();
        $this->pindahCetak($job, 'baru')->assertStatus(422);
        $this->assertSame('dicetak', $job->fresh()->status_cetak);
    }

    public function test_cetak_pesanan_belum_diverifikasi_tidak_bisa_diproses(): void
    {
        $job = $this->pesanan(1, false, false)->printJobs()->firstOrFail();

        $this->pindahCetak($job, 'dicetak')->assertStatus(422);
        $this->assertSame('baru', $job->fresh()->status_cetak);
    }

    public function test_pesanan_produk_dan_cetak_ikut_siap_saat_cetak_siap(): void
    {
        $order = $this->pesanan(1, true);
        $job = $order->printJobs()->firstOrFail();

        $this->pindahCetak($job, 'dicetak');
        $this->pindahCetak($job, 'siap');

        $this->assertSame(Order::SIAP, $order->fresh()->status);
    }

    public function test_pelanggan_tidak_bisa_memindah_antrian(): void
    {
        $job = $this->pesanan()->printJobs()->firstOrFail();

        $this->actingAs($this->user)->patchJson("/admin/pesanan-cetak/{$job->id}", ['status' => 'dicetak'])
            ->assertRedirect(route('admin.login'));
        $this->assertSame('baru', $job->fresh()->status_cetak);
    }

    // ================= BADGE SIDEBAR =================

    public function test_badge_sidebar_sesuai_data(): void
    {
        $this->pesanan(2);                 // 2 file di antrian
        $this->pesanan(1, false, false);   // 1 menunggu verifikasi

        $html = $this->actingAs($this->admin)->get('/admin/produk')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/Pesanan<\/span>\s*<span[^>]*>1<\/span>/', $html);
        $this->assertMatchesRegularExpression('/Pesanan Cetak<\/span>\s*<span[^>]*>2<\/span>/', $html);
    }
}
