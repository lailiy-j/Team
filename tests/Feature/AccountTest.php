<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_akun_menampilkan_data_pengguna_asli(): void
    {
        $user = $this->pelanggan(['name' => 'Ainun Rara', 'email' => 'ainunrara@gmail.com', 'whatsapp' => '081234567890']);

        $this->actingAs($user)->get('/akun')
            ->assertOk()
            ->assertSee('Ainun Rara')
            ->assertSee('AR')
            ->assertSee('ainun•••@gmail.com')
            ->assertSee('Belum ada pesanan')
            ->assertDontSee('AM-241020-0187'); // data dummy FE sudah tidak muncul
    }

    public function test_ubah_profil(): void
    {
        $user = $this->pelanggan();

        $this->actingAs($user)->put('/akun/profil', [
            'nama'     => 'Ainun Widyah',
            'email'    => 'ainun.baru@gmail.com',
            'whatsapp' => '081298765432',
        ])->assertRedirect(route('akun') . '#pengaturan')->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Ainun Widyah', $user->name);
        $this->assertSame('ainun.baru@gmail.com', $user->email);
        $this->assertSame('081298765432', $user->whatsapp);
    }

    public function test_ganti_email_harus_verifikasi_ulang(): void
    {
        Notification::fake();
        $user = $this->pelanggan(['email' => 'lama@gmail.com']);
        $this->assertTrue($user->hasVerifiedEmail());

        $this->actingAs($user)->put('/akun/profil', [
            'nama' => 'Ainun', 'email' => 'baru@gmail.com', 'whatsapp' => '081234567890',
        ]);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        Notification::assertSentTo($user->fresh(), VerifyEmail::class);
    }

    public function test_simpan_profil_tanpa_ganti_email_tetap_terverifikasi(): void
    {
        $user = $this->pelanggan(['email' => 'tetap@gmail.com']);

        $this->actingAs($user)->put('/akun/profil', [
            'nama' => 'Nama Baru', 'email' => 'tetap@gmail.com', 'whatsapp' => '081234567890',
        ]);

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_ubah_profil_email_dipakai_orang_lain_dan_wa_tidak_valid(): void
    {
        $this->pelanggan(['email' => 'dipakai@gmail.com']);
        $user = $this->pelanggan();

        $this->actingAs($user)->put('/akun/profil', [
            'nama'     => 'Ainun',
            'email'    => 'dipakai@gmail.com',
            'whatsapp' => '12345',
        ])->assertSessionHasErrorsIn('profil', ['email', 'whatsapp']);
    }

    public function test_ubah_kata_sandi(): void
    {
        $user = $this->pelanggan(['password' => 'lama12345']);

        $this->actingAs($user)->put('/akun/sandi', [
            'sandi_lama'       => 'lama12345',
            'sandi_baru'       => 'baru12345',
            'sandi_konfirmasi' => 'baru12345',
        ])->assertSessionHas('success');

        $this->assertTrue(Hash::check('baru12345', $user->fresh()->password));
    }

    public function test_ubah_kata_sandi_dengan_sandi_lama_salah_ditolak(): void
    {
        $user = $this->pelanggan(['password' => 'lama12345']);

        $this->actingAs($user)->put('/akun/sandi', [
            'sandi_lama'       => 'salah12345',
            'sandi_baru'       => 'baru12345',
            'sandi_konfirmasi' => 'baru12345',
        ])->assertSessionHasErrorsIn('sandi', ['sandi_lama' => 'Kata sandi lama salah.']);

        $this->assertTrue(Hash::check('lama12345', $user->fresh()->password));
    }

    public function test_matikan_dan_nyalakan_notifikasi_wa(): void
    {
        $user = $this->pelanggan();
        $this->assertTrue($user->fresh()->notif_wa);

        $this->actingAs($user)->put('/akun/notifikasi', []);
        $this->assertFalse($user->fresh()->notif_wa);

        $this->actingAs($user)->put('/akun/notifikasi', ['notif_wa' => '1']);
        $this->assertTrue($user->fresh()->notif_wa);
    }

    public function test_navbar_tamu_dan_pengguna_login(): void
    {
        $this->get('/katalog')->assertSee('Masuk');

        $this->actingAs($this->pelanggan(['name' => 'Budi Santoso']))
            ->get('/katalog')
            ->assertSee('BS');
    }
}
