<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Create the initial admin account for Abadi Makmur.
     */
    public function run()
    {
        // Credentials can be overridden via .env (ADMIN_EMAIL / ADMIN_PASSWORD)
        $email    = env('ADMIN_EMAIL') ?: 'admin@abadimakmur.id';
        $password = env('ADMIN_PASSWORD') ?: 'Admin@2024!';

        // Password default tertulis di GitHub → hanya boleh untuk database lokal (SQLite),
        // jangan sampai akun default tercipta lagi di database bersama (Supabase).
        if (! env('ADMIN_PASSWORD') && DB::connection()->getDriverName() !== 'sqlite') {
            $this->command->warn('⚠  AdminSeeder dilewati: isi ADMIN_EMAIL & ADMIN_PASSWORD di .env dulu.');
            $this->command->warn('   Password default tidak boleh dipakai di database bersama.');

            return;
        }

        DB::table('users')->updateOrInsert(
            ['email' => $email],
            [
                'name'       => 'Admin Abadi Makmur',
                'email'      => $email,
                'password'   => Hash::make($password),
                'role'       => 'admin',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $this->command->info('✅ Akun admin berhasil dibuat!');
        $this->command->info('   Email    : ' . $email);

        if (!env('ADMIN_PASSWORD')) {
            $this->command->info('   Password : ' . $password);
            $this->command->warn('   ⚠  Password default dipakai. Atur ADMIN_PASSWORD di .env untuk server publik!');
        }
    }
}
