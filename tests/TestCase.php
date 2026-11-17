<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Pengaman: test menghapus & membuat ulang tabel, jadi jangan pernah jalan di database tim (Supabase)
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            $this->fail('Test harus memakai SQLite :memory:. Cek phpunit.xml, jangan jalankan test ke Supabase.');
        }
    }

    protected function admin(array $attributes = []): User
    {
        return User::factory()->create(['role' => 'admin'] + $attributes);
    }

    protected function pelanggan(array $attributes = []): User
    {
        return User::factory()->create(['role' => 'user'] + $attributes);
    }
}
