<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login_admin(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/produk')->assertRedirect(route('admin.login'));
    }

    public function test_halaman_login_admin_bisa_dibuka(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);
    }

    public function test_admin_bisa_login_dan_last_login_tercatat(): void
    {
        $admin = $this->admin(['password' => 'rahasia123']);

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'rahasia123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertNotNull($admin->fresh()->last_login_at);
    }

    public function test_password_salah_ditolak(): void
    {
        $admin = $this->admin(['password' => 'rahasia123']);

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'salahsalah'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_pelanggan_tidak_bisa_masuk_admin(): void
    {
        $user = $this->pelanggan(['password' => 'rahasia123']);

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'rahasia123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_pelanggan_yang_sudah_login_tidak_bisa_buka_halaman_admin(): void
    {
        $this->actingAs($this->pelanggan())
            ->get('/admin')
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_login_dikunci_setelah_5_percobaan_salah(): void
    {
        $admin = $this->admin(['password' => 'rahasia123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => $admin->email, 'password' => 'salahsalah']);
        }

        // Password benar pun ditolak selama terkunci
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'rahasia123'])
            ->assertSessionHasErrors('email');

        $this->assertStringContainsString('Terlalu banyak percobaan masuk', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_admin_bisa_logout(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/logout')
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }
}
