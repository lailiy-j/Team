<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\URL;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class CustomerAuthTest extends TestCase
{
    use RefreshDatabase;

    // ---------- Registrasi ----------

    public function test_daftar_akun_baru_langsung_login(): void
    {
        $this->post('/register', [
            'email'                 => 'ainun.rara@gmail.com',
            'password'              => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('akun'));

        $user = User::where('email', 'ainun.rara@gmail.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Ainun Rara', $user->name);
        $this->assertSame('user', $user->fresh()->role);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_domain_email_palsu_ditolak_saat_cek_dns_aktif(): void
    {
        config(['auth.email_dns_check' => true]);

        // TLD .invalid dijamin tidak pernah ada (RFC 2606), jadi test ini tidak bergantung internet
        $this->post('/register', [
            'email'                 => 'abay@ngasal123.invalid',
            'password'              => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors(['email' => 'Email tidak valid atau domainnya tidak ditemukan. Gunakan email asli.']);

        $this->assertDatabaseMissing('users', ['email' => 'abay@ngasal123.invalid']);
    }

    // ---------- Verifikasi email ----------

    public function test_daftar_mengirim_link_verifikasi_dan_belum_terverifikasi(): void
    {
        Notification::fake();

        $this->post('/register', [
            'email'                 => 'baru@gmail.com',
            'password'              => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $user = User::where('email', 'baru@gmail.com')->firstOrFail();
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $n) use ($user) {
            $this->assertSame('Verifikasi Email · Teman Abadi Makmur', $n->toMail($user)->subject);
            return true;
        });
    }

    public function test_belum_verifikasi_tidak_bisa_checkout_tapi_bisa_lihat_akun(): void
    {
        $user = $this->pelanggan(['email_verified_at' => null]);

        $this->actingAs($user)->get('/akun')->assertOk()->assertSee('Email belum diverifikasi');
        $this->actingAs($user)->get('/checkout')->assertRedirect(route('verification.notice'));
        $this->actingAs($user)->get('/email/verifikasi')->assertRedirect(route('akun'))->assertSessionHas('error');
    }

    public function test_belum_verifikasi_dengan_isi_keranjang_dijelaskan_di_keranjang(): void
    {
        $this->seed([\Database\Seeders\CategorySeeder::class, \Database\Seeders\ProductSeeder::class]);
        $user = $this->pelanggan(['email_verified_at' => null]);
        $this->actingAs($user)->post('/keranjang', ['product_id' => \App\Models\Product::where('slug', 'pensil-2b-kayu')->value('id')]);

        $this->actingAs($user)->get('/email/verifikasi')->assertRedirect(route('keranjang'));
        $this->actingAs($user)->get('/keranjang')
            ->assertSee('Verifikasi email dulu untuk checkout')
            ->assertSee('Kirim ulang link verifikasi')
            ->assertDontSee('href="' . route('checkout') . '"', false);

        // Sudah verifikasi → tombol Checkout aktif
        $user->markEmailAsVerified();
        $this->actingAs($user->fresh())->get('/keranjang')->assertSee('href="' . route('checkout') . '"', false);
    }

    public function test_link_verifikasi_memverifikasi_email(): void
    {
        $user = $this->pelanggan(['email_verified_at' => null]);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id, 'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)->get($url)->assertRedirect(route('akun'))->assertSessionHas('success');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        // Sudah terverifikasi → lolos ke checkout (keranjang kosong dialihkan ke keranjang, bukan ke verifikasi)
        $this->actingAs($user->fresh())->get('/checkout')->assertRedirect(route('keranjang'));
    }

    public function test_link_verifikasi_palsu_ditolak(): void
    {
        $user = $this->pelanggan(['email_verified_at' => null]);

        $this->actingAs($user)->get("/email/verifikasi/{$user->id}/" . sha1($user->email))->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_kirim_ulang_link_verifikasi(): void
    {
        Notification::fake();
        $user = $this->pelanggan(['email_verified_at' => null]);

        $this->actingAs($user)->post('/email/verifikasi/kirim-ulang')->assertSessionHas('success');
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_daftar_tidak_bisa_jadi_admin_lewat_form(): void
    {
        $this->post('/register', [
            'email'                 => 'licik@gmail.com',
            'password'              => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role'                  => 'admin',
        ]);

        $this->assertSame('user', User::where('email', 'licik@gmail.com')->value('role'));
    }

    public function test_validasi_daftar(): void
    {
        $this->pelanggan(['email' => 'sudah@ada.com']);

        $this->post('/register', ['email' => 'sudah@ada.com', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertSessionHasErrors(['email' => 'Email sudah terdaftar. Silakan login.']);

        $this->post('/register', ['email' => 'baru@ada.com', 'password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh'])
            ->assertSessionHasErrors('password');

        $this->post('/register', ['email' => 'baru@ada.com', 'password' => 'rahasia123', 'password_confirmation' => 'beda12345'])
            ->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    // ---------- Login & logout ----------

    public function test_login_pelanggan(): void
    {
        $user = $this->pelanggan(['password' => 'rahasia123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123'])
            ->assertRedirect(route('akun'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_login_salah_ditolak_dan_dikunci_setelah_5_kali(): void
    {
        $user = $this->pelanggan(['password' => 'rahasia123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'salah123'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah. Silakan coba lagi.']);

        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah123']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123'])->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_admin_login_lewat_form_pelanggan_diarahkan_ke_dashboard_admin(): void
    {
        $admin = $this->admin(['password' => 'rahasia123']);

        $this->post('/login', ['email' => $admin->email, 'password' => 'rahasia123'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_halaman_akun_wajib_login(): void
    {
        $this->get('/akun')->assertRedirect(route('login'));
    }

    public function test_yang_sudah_login_tidak_bisa_buka_halaman_login(): void
    {
        $this->actingAs($this->pelanggan())->get('/login')->assertRedirect(route('akun'));
        $this->actingAs($this->pelanggan())->get('/register')->assertRedirect(route('akun'));
    }

    public function test_logout(): void
    {
        $this->actingAs($this->pelanggan())
            ->post('/logout')
            ->assertRedirect(route('beranda'));

        $this->assertGuest();
    }

    // ---------- Lupa & reset kata sandi ----------

    public function test_kirim_link_reset_ke_email_terdaftar(): void
    {
        Notification::fake();
        $user = $this->pelanggan();

        $this->post('/lupa-password', ['email' => $user->email])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use ($user) {
            $mail = $n->toMail($user);
            $this->assertSame('Buat Kata Sandi Baru · Teman Abadi Makmur', $mail->subject);
            $this->assertStringContainsString('/reset-password/' . $n->token, $mail->actionUrl);
            return true;
        });
    }

    public function test_email_tidak_terdaftar_dapat_pesan_yang_sama(): void
    {
        Notification::fake();

        // Pesan sama supaya tidak bisa dipakai mengecek email siapa yang terdaftar
        $this->post('/lupa-password', ['email' => 'tidak@ada.com'])->assertSessionHas('status');
        Notification::assertNothingSent();
    }

    public function test_reset_kata_sandi_dengan_token_valid(): void
    {
        $user = $this->pelanggan(['password' => 'lama12345']);
        $token = Password::createToken($user);

        $this->get("/reset-password/{$token}?email={$user->email}")->assertOk()->assertSee('name="token"', false);

        $this->post('/reset-password', [
            'token'                 => $token,
            'email'                 => $user->email,
            'password'              => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])->assertRedirect(route('login'))->assertSessionHas('status');

        $this->assertTrue(Hash::check('baru12345', $user->fresh()->password));
    }

    public function test_reset_dengan_token_palsu_ditolak(): void
    {
        $user = $this->pelanggan(['password' => 'lama12345']);

        $this->post('/reset-password', [
            'token'                 => 'token-palsu',
            'email'                 => $user->email,
            'password'              => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('lama12345', $user->fresh()->password));
    }
}
