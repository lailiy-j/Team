<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Kategori produk (sesuai halaman Katalog & Admin Produk).
     * 'keywords' dipakai chatbot untuk mengenali kategori, mis. "bolpen" → Alat Tulis.
     */
    public function run(): void
    {
        $kategori = [
            ['nama' => 'Alat Tulis',           'kode' => 'AT', 'keywords' => 'pulpen,bolpen,pena,pen,pensil,spidol,stabilo,highlighter,penghapus,setip,penggaris,tipe x,tipex,correction'],
            ['nama' => 'Buku & Kertas',        'kode' => 'BK', 'keywords' => 'buku,buku tulis,kertas,hvs,folio,binder,notebook,catatan,a4,f4'],
            ['nama' => 'Perlengkapan Sekolah', 'kode' => 'PS', 'keywords' => 'tas,tempat pensil,kotak pensil,botol,seragam,sekolah'],
            ['nama' => 'Gambar & Seni',        'kode' => 'GS', 'keywords' => 'pensil warna,krayon,crayon,cat,cat air,kuas,gambar,mewarnai,sketsa'],
            ['nama' => 'Map & Arsip',          'kode' => 'MA', 'keywords' => 'map,ordner,klip,amplop,arsip,stopmap,clear holder'],
            ['nama' => 'Aksesoris Meja',       'kode' => 'AM', 'keywords' => 'stapler,staples,gunting,lem,selotip,lakban,cutter,meja'],
        ];

        foreach ($kategori as $k) {
            Category::updateOrCreate(['kode' => $k['kode']], $k);
        }
    }
}
