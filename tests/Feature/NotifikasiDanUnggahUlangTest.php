<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\StatusPesanan;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotifikasiDanUnggahUlangTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, ProductSeeder::class]);
        Storage::fake('local');
        Notification::fake();
        $this->user = $this->pelanggan(['whatsapp' => '081234567890']);
    }

    private function bukti(string $nama = 'bukti.jpg'): UploadedFile
    {
        return UploadedFile::fake()->create($nama, 200, 'image/jpeg');
    }

    /** Pesanan produk + cetak lewat alur asli. */
    private function buatPesanan(bool $denganCetak = false): Order
    {
        $pulpen = Product::where('slug', 'pulpen-gel-05-mm')->firstOrFail();
        $this->actingAs($this->user)->post('/keranjang', ['product_id' => $pulpen->id, 'qty' => 1, 'warna' => 'Biru']);

        if ($denganCetak) {
            $this->actingAs($this->user)->post('/layanan-cetak', [
                'dokumen' => UploadedFile::fake()->create('skripsi.pdf', 100, 'application/pdf'),
                'jenis' => 'bw', 'ukuran' => 'A4', 'halaman' => '1-10', 'salinan' => 1,
            ]);
        }

        $this->actingAs($this->user)->post('/checkout', [
            'nama' => 'Ainun Rara', 'whatsapp' => '081234567890', 'bukti' => $this->bukti(),
        ]);

        return Order::latest('id')->firstOrFail();
    }

    // ================= NOTIFIKASI EMAIL =================

    public function test_email_terkirim_saat_diverifikasi_dan_siap_diambil(): void
    {
        $order = $this->buatPesanan();
        $admin = $this->admin();

        $this->actingAs($admin)->postJson("/admin/pesanan/{$order->id}/verifikasi")->assertOk();
        Notification::assertSentTo($this->user, StatusPesanan::class, fn ($n) => $n->jenis === StatusPesanan::DIVERIFIKASI);

        $this->actingAs($admin)->patchJson("/admin/pesanan/{$order->id}/status", ['status' => Order::SIAP])->assertOk();
        Notification::assertSentTo($this->user, StatusPesanan::class, fn ($n) => $n->jenis === StatusPesanan::SIAP);

        // Klik "Siap Diambil" lagi tidak mengirim email kedua
        $this->actingAs($admin)->patchJson("/admin/pesanan/{$order->id}/status", ['status' => Order::SIAP])->assertOk();
        Notification::assertSentToTimes($this->user, StatusPesanan::class, 2);

        // Salah klik Selesai lalu dikembalikan ke Siap Diambil: tidak ada email lagi
        $this->actingAs($admin)->patchJson("/admin/pesanan/{$order->id}/status", ['status' => Order::SELESAI])->assertOk();
        $this->actingAs($admin)->patchJson("/admin/pesanan/{$order->id}/status", ['status' => Order::SIAP])->assertOk();
        Notification::assertSentToTimes($this->user, StatusPesanan::class, 2);
    }

    public function test_email_terkirim_saat_ditolak_berisi_alasan(): void
    {
        $order = $this->buatPesanan();

        $this->actingAs($this->admin())->postJson("/admin/pesanan/{$order->id}/tolak", ['alasan' => 'Nominal kurang'])->assertOk();

        Notification::assertSentTo($this->user, StatusPesanan::class, function (StatusPesanan $n) {
            $mail = $n->toMail($this->user);

            return $n->jenis === StatusPesanan::DITOLAK && in_array('Alasan: Nominal kurang', $mail->introLines, true);
        });
    }

    public function test_email_siap_diambil_dari_antrian_cetak(): void
    {
        $order = $this->buatPesanan(denganCetak: true);
        $admin = $this->admin();
        $this->actingAs($admin)->postJson("/admin/pesanan/{$order->id}/verifikasi")->assertOk();

        $job = $order->printJobs()->firstOrFail();
        $this->actingAs($admin)->patchJson("/admin/pesanan-cetak/{$job->id}", ['status' => 'dicetak'])->assertOk();
        Notification::assertSentToTimes($this->user, StatusPesanan::class, 1); // baru email verifikasi

        $this->actingAs($admin)->patchJson("/admin/pesanan-cetak/{$job->id}", ['status' => 'siap'])->assertOk();
        $this->assertSame(Order::SIAP, $order->fresh()->status);
        Notification::assertSentTo($this->user, StatusPesanan::class, fn ($n) => $n->jenis === StatusPesanan::SIAP);
    }

    public function test_tidak_ada_email_kalau_notifikasi_dimatikan(): void
    {
        $order = $this->buatPesanan();
        $this->actingAs($this->user)->put('/akun/notifikasi', []); // checkbox tidak dicentang = mati

        $this->actingAs($this->admin())->postJson("/admin/pesanan/{$order->id}/verifikasi")->assertOk();

        Notification::assertNothingSent();
    }

    public function test_gagal_kirim_email_tidak_membatalkan_verifikasi(): void
    {
        Notification::swap(new class extends \Illuminate\Support\Testing\Fakes\NotificationFake {
            public function send($notifiables, $notification): void
            {
                throw new \RuntimeException('SMTP mati');
            }
        });

        $order = $this->buatPesanan();
        $this->actingAs($this->admin())->postJson("/admin/pesanan/{$order->id}/verifikasi")->assertOk();

        $this->assertSame(Order::DIPROSES, $order->fresh()->status);
    }

    // ================= UNGGAH ULANG BUKTI =================

    public function test_pesanan_ditolak_bisa_unggah_ulang_bukti(): void
    {
        $order = $this->buatPesanan(denganCetak: true);
        $buktiLama = $order->bukti_path;
        $this->actingAs($this->admin())->postJson("/admin/pesanan/{$order->id}/tolak", ['alasan' => 'Buram'])->assertOk();

        $this->actingAs($this->user)->get("/nota/{$order->id}")->assertSee('Kirim Ulang Bukti');

        $this->actingAs($this->user)->post("/nota/{$order->id}/bukti", ['bukti' => $this->bukti('baru.jpg')])
            ->assertRedirect(route('nota', $order));

        $order->refresh();
        $this->assertSame(Order::MENUNGGU, $order->status);
        $this->assertNull($order->alasan_tolak);
        $this->assertNotSame($buktiLama, $order->bukti_path);
        Storage::disk('local')->assertMissing($buktiLama);
        Storage::disk('local')->assertExists($order->bukti_path);
        $this->assertSame(1, $order->printJobs()->count()); // isi pesanan tetap

        // Setelah dikirim ulang, admin bisa memverifikasi seperti biasa
        $this->actingAs($this->admin())->postJson("/admin/pesanan/{$order->id}/verifikasi")->assertOk();
    }

    public function test_unggah_ulang_hanya_untuk_pesanan_ditolak_milik_sendiri(): void
    {
        $order = $this->buatPesanan();

        // Masih menunggu verifikasi → tidak boleh ganti bukti
        $this->actingAs($this->user)->post("/nota/{$order->id}/bukti", ['bukti' => $this->bukti()])
            ->assertSessionHas('error');
        $this->assertSame(1, count(Storage::disk('local')->files('bukti')));

        $this->actingAs($this->admin())->postJson("/admin/pesanan/{$order->id}/tolak", ['alasan' => 'Buram']);

        // Pelanggan lain → 404
        $this->actingAs($this->pelanggan())->post("/nota/{$order->id}/bukti", ['bukti' => $this->bukti()])->assertNotFound();

        // Admin membuka nota: tidak ada form unggah ulang
        $this->actingAs($this->admin())->get("/nota/{$order->id}")->assertDontSee('Kirim Ulang Bukti');

        // Bukan gambar → ditolak validasi
        $this->actingAs($this->user)->post("/nota/{$order->id}/bukti", [
            'bukti' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('bukti');
        $this->assertSame(Order::DITOLAK, $order->fresh()->status);
    }
}
