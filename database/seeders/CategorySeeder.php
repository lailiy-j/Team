<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Kategori produk (sesuai halaman Katalog & Admin Produk).
     */
    public function run(): void
    {
        $kategori = [
            ['nama' => 'Alat Tulis',           'kode' => 'AT'],
            ['nama' => 'Buku & Kertas',        'kode' => 'BK'],
            ['nama' => 'Perlengkapan Sekolah', 'kode' => 'PS'],
            ['nama' => 'Gambar & Seni',        'kode' => 'GS'],
            ['nama' => 'Map & Arsip',          'kode' => 'MA'],
            ['nama' => 'Aksesoris Meja',       'kode' => 'AM'],
        ];

        foreach ($kategori as $k) {
            Category::updateOrCreate(['kode' => $k['kode']], $k);
        }
    }
}
