<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;
use ZipArchive;

/**
 * Deteksi jumlah halaman dokumen cetak.
 *  - PDF  : dibaca dengan smalot/pdfparser (cadangan: hitung objek /Type /Page)
 *  - DOCX : dari docProps/app.xml (<Pages>), ditulis Word saat file disimpan
 *  - JPG/PNG : 1 halaman
 * Mengembalikan null kalau tidak bisa dipastikan (mis. PDF terenkripsi / rusak,
 * DOCX dari aplikasi yang tidak menulis jumlah halaman). Pelanggan tetap bisa
 * mengisi rentang halaman sendiri.
 */
class HitungHalamanDokumen
{
    /**
     * Perkiraan jumlah halaman untuk ditampilkan / mengisi otomatis form.
     * Boleh meleset (metadata DOCX, hitungan cadangan PDF), jadi jangan dipakai untuk menolak input.
     */
    public function hitung(string $path, string $ekstensi): ?int
    {
        $jumlah = match (strtolower($ekstensi)) {
            'pdf'                => $this->pdf($path) ?? $this->pdfCadangan($path),
            'docx'               => $this->docx($path),
            'jpg', 'jpeg', 'png' => 1,
            default              => null,
        };

        return $jumlah && $jumlah > 0 ? $jumlah : null;
    }

    /**
     * Jumlah halaman yang pasti benar: hanya PDF yang berhasil dibaca parser, dan gambar (1).
     * Dipakai server untuk menolak rentang halaman yang melebihi isi dokumen.
     */
    public function hitungPasti(string $path, string $ekstensi): ?int
    {
        $jumlah = match (strtolower($ekstensi)) {
            'pdf'                => $this->pdf($path),
            'jpg', 'jpeg', 'png' => 1,
            default              => null,
        };

        return $jumlah && $jumlah > 0 ? $jumlah : null;
    }

    private function pdf(string $path): ?int
    {
        try {
            // Isi gambar tidak disimpan di memori: cukup struktur halaman yang dibutuhkan
            $config = new Config();
            $config->setRetainImageContent(false);

            return count((new Parser([], $config))->parseFile($path)->getPages()) ?: null;
        } catch (\Throwable $e) {
            Log::info('Gagal membaca PDF dengan pdfparser: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Cadangan untuk PDF yang tidak bisa diparse penuh: hitung objek halaman.
     * Bisa meleset untuk PDF yang objeknya dikompres, jadi hanya dipakai kalau parser gagal.
     */
    private function pdfCadangan(string $path): ?int
    {
        $isi = @file_get_contents($path);
        if ($isi === false) {
            return null;
        }

        return preg_match_all('#/Type\s*/Page(?!s)\b#', $isi) ?: null;
    }

    private function docx(string $path): ?int
    {
        if (! class_exists(ZipArchive::class)) {
            return null;
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return null;
        }

        $xml = $zip->getFromName('docProps/app.xml');
        $zip->close();

        if ($xml && preg_match('#<Pages>(\d+)</Pages>#', $xml, $m)) {
            return (int) $m[1];
        }

        return null;
    }
}
