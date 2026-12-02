<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\OrderController;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PesananHalamanTest extends TestCase
{
    use RefreshDatabase;

    private function pesanan(User $user, array $atribut = []): Order
    {
        $o = new Order(($atribut + [
            'user_id' => $user->id, 'nama' => 'Pelanggan', 'whatsapp' => '081200000000', 'bukti_path' => 'bukti/x.jpg',
        ]));
        $o->status = $atribut['status'] ?? Order::MENUNGGU;
        $o->kode = $atribut['kode'] ?? null;
        $o->total = 10000;
        $o->save();

        return $o;
    }

    public function test_pagination_tab_dan_jumlah_dari_server(): void
    {
        $user = $this->pelanggan();
        for ($i = 0; $i < OrderController::PER_HALAMAN + 5; $i++) {
            $this->pesanan($user);
        }
        $this->pesanan($user, ['status' => Order::SELESAI, 'kode' => 'AM-261121-0001']);
        $admin = $this->admin();

        $hal1 = $this->actingAs($admin)->get('/admin/pesanan')->assertOk();
        $this->assertCount(OrderController::PER_HALAMAN, $hal1->viewData('pesanan'));
        $this->assertSame(26, $hal1->viewData('halaman')->total());
        $this->assertSame(26, $hal1->viewData('jumlah')['']);
        $this->assertSame(25, $hal1->viewData('jumlah')[Order::MENUNGGU]);
        $this->assertSame(1, $hal1->viewData('jumlah')[Order::SELESAI]);
        $this->assertSame(0, $hal1->viewData('jumlah')[Order::DITOLAK]);

        $hal2 = $this->actingAs($admin)->get('/admin/pesanan?page=2')->assertOk();
        $this->assertCount(6, $hal2->viewData('pesanan'));

        $selesai = $this->actingAs($admin)->get('/admin/pesanan?status=selesai')->assertOk();
        $this->assertSame(['AM-261121-0001'], $selesai->viewData('pesanan')->pluck('kode')->all());

        $this->actingAs($admin)->get('/admin/pesanan?status=ngawur')->assertSessionHasErrors('status');
    }

    public function test_cari_order_id_nama_atau_whatsapp(): void
    {
        $user = $this->pelanggan();
        $this->pesanan($user, ['nama' => 'Ainun Rara', 'whatsapp' => '081234567890']);
        $this->pesanan($user, ['nama' => 'Budi', 'status' => Order::DIPROSES, 'kode' => 'AM-261121-0007']);
        $this->pesanan($user, ['nama' => 'Citra']);
        $admin = $this->admin();

        $cari = fn (string $q) => $this->actingAs($admin)->get('/admin/pesanan?cari=' . urlencode($q))->viewData('pesanan')->pluck('nama')->all();

        $this->assertSame(['Budi'], $cari('am-261121-0007'));
        $this->assertSame(['Ainun Rara'], $cari('rara'));
        $this->assertSame(['Ainun Rara'], $cari('34567'));

        // Angka di tab ikut hasil pencarian
        $res = $this->actingAs($admin)->get('/admin/pesanan?cari=budi');
        $this->assertSame(1, $res->viewData('jumlah')['']);
        $this->assertSame(1, $res->viewData('jumlah')[Order::DIPROSES]);
    }

    public function test_polling_terbaru_mengirim_jumlah_per_status(): void
    {
        $user = $this->pelanggan();
        $this->pesanan($user);
        $this->pesanan($user, ['status' => Order::DITOLAK]);

        $this->actingAs($this->admin())
            ->getJson('/admin/pesanan/terbaru?sejak=' . urlencode(now()->subMinute()->toIso8601String()))
            ->assertOk()
            ->assertJsonCount(2, 'pesanan')
            ->assertJsonPath('jumlah.' . Order::MENUNGGU, 1)
            ->assertJsonPath('jumlah.' . Order::DITOLAK, 1);
    }
}
