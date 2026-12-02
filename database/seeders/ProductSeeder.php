<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Produk contoh, diambil dari data dummy FE (katalog, beranda, detail, admin produk).
     * Ganti dengan data asli dari toko kalau sudah ada.
     */
    public function run(): void
    {
        $produk = [
            // ── Alat Tulis ──
            [
                'kategori' => 'AT', 'nama' => 'Pulpen Gel 0.5 mm', 'harga' => 3500, 'stok' => 96, 'terjual' => 280, 'best' => true,
                'deskripsi' => 'Pulpen gel dengan ujung 0,5 mm, tinta cepat kering dan nyaman digenggam — cocok untuk menulis catatan sekolah maupun kantor.',
                'gambar' => 'images/produk/pulpen-gel.jpeg',
                'warna' => [
                    ['nama' => 'Hitam', 'kode' => '#1f1f1f'],
                    ['nama' => 'Biru',  'kode' => '#1d4ed8'],
                    ['nama' => 'Merah', 'kode' => '#b91c1c'],
                ],
                'spesifikasi' => ['Ukuran mata pena' => '0,5 mm', 'Jenis tinta' => 'Gel', 'Satuan' => 'Per pcs'],
            ],
            ['kategori' => 'AT', 'nama' => 'Pensil 2B Kayu',             'harga' => 3000, 'stok' => 200, 'terjual' => 140],
            ['kategori' => 'AT', 'nama' => 'Spidol Whiteboard Hitam',    'harga' => 8000, 'stok' => 0,   'terjual' => 90],
            ['kategori' => 'AT', 'nama' => 'Stabilo Highlighter Kuning', 'harga' => 7500, 'stok' => 60,  'terjual' => 85],
            ['kategori' => 'AT', 'nama' => 'Penghapus Putih Kecil',      'harga' => 2000, 'stok' => 150, 'terjual' => 210],
            ['kategori' => 'AT', 'nama' => 'Penggaris Besi 30 cm',       'harga' => 6000, 'stok' => 35,  'terjual' => 60],

            // ── Buku & Kertas ──
            [
                'kategori' => 'BK', 'nama' => 'Buku Tulis 58 Lembar', 'harga' => 4000, 'stok' => 120, 'terjual' => 320, 'best' => true,
                'deskripsi' => 'Buku tulis bergaris 58 lembar.',
                'gambar' => 'images/produk/buku-tulis-58.jpeg',
            ],
            [
                'kategori' => 'BK', 'nama' => 'Kertas HVS A4 70gsm (1 rim)', 'harga' => 52000, 'satuan' => 'rim', 'stok' => 8, 'terjual' => 150, 'best' => true,
                'deskripsi' => 'Kertas HVS A4 70gsm, 1 rim isi 500 lembar.',
                'gambar' => 'images/produk/hvs-a4.jpeg',
            ],
            ['kategori' => 'BK', 'nama' => 'Buku Folio Bergaris 50 Lbr', 'harga' => 9000, 'stok' => 45, 'terjual' => 70],

            // ── Gambar & Seni ──
            [
                'kategori' => 'GS', 'nama' => 'Pensil Warna Isi 12', 'harga' => 18000, 'stok' => 24, 'terjual' => 90, 'best' => true,
                'gambar' => 'images/produk/pensil-warna-12.jpeg',
            ],

            // ── Perlengkapan Sekolah ──
            ['kategori' => 'PS', 'nama' => 'Tempat Pensil Kain', 'harga' => 25000, 'stok' => 15, 'terjual' => 40],
        ];

        $kategori = Category::pluck('id', 'kode');

        foreach ($produk as $p) {
            $p['category_id'] = $kategori[$p['kategori']];
            unset($p['kategori']);

            Product::updateOrCreate(['nama' => $p['nama']], $p);
        }
    }
}
