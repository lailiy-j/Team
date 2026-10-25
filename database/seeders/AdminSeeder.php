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
        DB::table('users')->updateOrInsert(
            ['email' => 'admin@abadimakmur.id'],
            [
                'name'       => 'Admin Abadi Makmur',
                'email'      => 'admin@abadimakmur.id',
                'password'   => Hash::make('Admin@2024!'),
                'role'       => 'admin',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $this->command->info('✅ Akun admin berhasil dibuat!');
        $this->command->info('   Email    : admin@abadimakmur.id');
        $this->command->info('   Password : Admin@2024!');
        $this->command->warn('   ⚠  Segera ganti password setelah login pertama!');
    }
}
