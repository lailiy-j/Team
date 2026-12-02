<?php

namespace App\Services\Chatbot;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;
use ZipArchive;

/**
 * Cari barang katalog dari dokumen yang dikirim pelanggan lewat chatbot
 * (mis. daftar belanja / daftar kebutuhan sekolah dalam PDF atau DOCX).
 *
 * Sengaja hanya membaca TEKS dokumen, tanpa AI pengenal gambar:
 *  - hasilnya bisa dijelaskan (barang muncul karena namanya tertulis di dokumen),
 *  - isi dokumen tidak dikirim ke layanan luar, dan file tidak disimpan.
 * Gambar (JPG/PNG) dan PDF hasil scan tidak berisi teks → chatbot memberi tahu batasannya.
 */
class DocumentSearch
{
    /** Teks yang dibaca dibatasi supaya dokumen besar tidak memberatkan server. */
    public const MAKS_KARAKTER = 20000;

    public const MAKS_HALAMAN_PDF = 20;

    /** Kata pada nama produk yang terlalu umum untuk dijadikan penanda (warna, ukuran, satuan). */
    private const KATA_UMUM = [
        'isi', 'set', 'pak', 'pack', 'pcs', 'lembar', 'lbr', 'buah', 'rim', 'gsm', 'ukuran', 'kecil', 'besar',
        'sedang', 'warna', 'hitam', 'putih', 'merah', 'biru', 'hijau', 'kuning', 'kayu', 'besi', 'plastik',
        'kertas', 'dan', 'untuk', 'dengan',
    ];

    public function supportsTextSearch(string $ekstensi): bool
    {
        return in_array(strtolower($ekstensi), ['pdf', 'docx'], true);
    }

    /**
     * Ambil teks dokumen (huruf kecil, tanpa tanda baca). null = tidak ada teks yang bisa dibaca.
     */
    public function extractText(string $path, string $ekstensi): ?string
    {
        $teks = match (strtolower($ekstensi)) {
            'pdf'   => $this->teksPdf($path),
            'docx'  => $this->teksDocx($path),
            default => null,
        };

        if ($teks === null) {
            return null;
        }

        $teks = mb_strtolower(mb_substr($teks, 0, self::MAKS_KARAKTER));
        $teks = trim(preg_replace('/\s+/u', ' ', preg_replace('/[^\p{L}\p{N}]+/u', ' ', $teks)));

        return mb_strlen($teks) >= 3 ? $teks : null;
    }

    /**
     * Produk yang namanya disebut di teks dokumen, urut dari yang paling cocok.
     * Aturan: kata utama nama produk (mis. "pulpen" pada "Pulpen Gel 0.5 mm") harus ada di dokumen;
     * makin banyak kata nama yang ikut muncul, makin tinggi urutannya.
     * Kategori yang disebut lewat kata kuncinya (mis. "bolpen") ikut menyumbang produk terlarisnya.
     */
    public function findProducts(string $teks, int $max = 5): Collection
    {
        $kata = array_flip(explode(' ', $teks));

        $skor = Product::with('category')->get()
            ->map(function (Product $p) use ($kata) {
                $token = $this->tokenNama($p->nama);
                if (! $token || ! isset($kata[$token[0]])) {
                    return null;
                }

                $cocok = count(array_filter($token, fn (string $t) => isset($kata[$t])));

                return ['produk' => $p, 'skor' => $cocok / count($token) + $cocok];
            })
            ->filter()
            ->sortByDesc(fn (array $h) => [$h['produk']->stok > 0 ? 1 : 0, $h['skor'], $h['produk']->terjual])
            ->pluck('produk');

        // Kategori disebut lewat kata kuncinya, tapi belum ada produknya yang cocok
        $sudah = $skor->pluck('category_id')->unique()->all();
        $tambahan = Category::query()->get()
            ->filter(fn (Category $k) => ! in_array($k->id, $sudah, true) && $this->sebutKategori($k, $teks))
            ->flatMap(fn (Category $k) => Product::with('category')->where('category_id', $k->id)->tersedia()
                ->orderByDesc('best')->orderByDesc('terjual')->limit(2)->get());

        return $skor->concat($tambahan)->unique('id')->take($max)->values();
    }

    /**
     * Kata penanda dari nama produk: huruf, minimal 3 karakter, bukan kata umum.
     *
     * @return string[]
     */
    private function tokenNama(string $nama): array
    {
        $token = preg_split('/[^\p{L}]+/u', mb_strtolower($nama), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_filter(
            $token,
            fn (string $t) => mb_strlen($t) >= 3 && ! in_array($t, self::KATA_UMUM, true),
        ));
    }

    private function sebutKategori(Category $kategori, string $teks): bool
    {
        foreach (explode(',', (string) $kategori->keywords) as $kunci) {
            $kunci = trim(mb_strtolower($kunci));
            // Kata kunci pendek/umum (mis. "a4", "pen") mudah salah cocok di teks panjang
            if (mb_strlen($kunci) >= 4 && preg_match('/(^| )' . preg_quote($kunci, '/') . '( |$)/u', $teks)) {
                return true;
            }
        }

        return false;
    }

    private function teksPdf(string $path): ?string
    {
        try {
            $config = new Config();
            $config->setRetainImageContent(false);
            $pages = (new Parser([], $config))->parseFile($path)->getPages();

            $teks = '';
            foreach (array_slice($pages, 0, self::MAKS_HALAMAN_PDF) as $page) {
                $teks .= ' ' . $page->getText();
                if (mb_strlen($teks) > self::MAKS_KARAKTER) {
                    break;
                }
            }

            return $teks;
        } catch (\Throwable $e) {
            Log::info('chatbot.lampiran_pdf_gagal', ['error' => $e->getMessage()]);

            return null;
        }
    }

    private function teksDocx(string $path): ?string
    {
        if (! class_exists(ZipArchive::class)) {
            return null;
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return null;
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if (! $xml) {
            return null;
        }

        // Akhir paragraf / baris jadi spasi supaya kata dari baris berbeda tidak menempel
        $xml = preg_replace('#</w:p>|<w:br[^>]*/>|<w:tab[^>]*/>#', ' ', $xml);

        return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
