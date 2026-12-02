<?php

namespace App\Services\Chatbot;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Kueri rekomendasi produk — SDD M-04 langkah (3), FR-15/16/17/19.
 * Semua data diambil dari database, jadi harga & stok yang tampil selalu yang terbaru.
 */
class RecommendationService
{
    /** Kata yang diabaikan saat mencari produk berdasarkan nama. */
    private const STOPWORDS = [
        'ada', 'yang', 'apa', 'apakah', 'mau', 'saya', 'aku', 'untuk', 'buat', 'dan', 'atau', 'di', 'ke',
        'ya', 'kak', 'min', 'dong', 'deh', 'sih', 'berapa', 'harga', 'harganya', 'nya', 'ini', 'itu',
        'tidak', 'gak', 'ga', 'nggak', 'jual', 'cari', 'butuh', 'perlu', 'stok', 'masih', 'tersedia',
    ];

    private int $limit;

    public function __construct(?int $limit = null)
    {
        $this->limit = $limit ?? (int) config('chatbot.max_products', 5);
    }

    /** FR-15: harga terendah (opsional dalam kategori). */
    public function cheapest(?int $categoryId = null): Collection
    {
        return $this->base($categoryId)->orderBy('harga')->limit($this->limit)->get();
    }

    /** FR-16: harga tertinggi / premium (opsional dalam kategori). */
    public function mostExpensive(?int $categoryId = null): Collection
    {
        return $this->base($categoryId)->orderByDesc('harga')->limit($this->limit)->get();
    }

    /**
     * FR-17: terlaris berdasarkan kolom terjual (bertambah saat pembayaran diverifikasi).
     * Produk yang ditandai Best Seller manual oleh admin didahulukan (asumsi SRS).
     */
    public function bestSeller(?int $categoryId = null): Collection
    {
        return $this->base($categoryId)
            ->orderByDesc('best')
            ->orderByDesc('terjual')->orderBy('harga')->limit($this->limit)->get();
    }

    /**
     * Produk relevan untuk konteks prompt LLM (maks. $max, SDD: 30):
     * cocok nama → satu kategori → sisanya produk terlaris.
     */
    public function relevantForPrompt(string $normalizedText, ?int $categoryId, int $max = 30): Collection
    {
        $result = collect();

        $words = array_filter(
            explode(' ', $normalizedText),
            fn (string $w) => mb_strlen($w) >= 3 && ! in_array($w, self::STOPWORDS, true),
        );

        if ($words) {
            $byName = Product::with('category')
                ->where(function (Builder $q) use ($words) {
                    foreach ($words as $word) {
                        // LOWER(...) LIKE supaya tidak peka huruf besar di PostgreSQL maupun SQLite
                        $q->orWhereRaw('LOWER(nama) LIKE ?', ['%'.$word.'%']);
                    }
                })
                ->orderByDesc('stok')
                ->limit(15)
                ->get();
            $result = $result->merge($byName);
        }

        if ($categoryId) {
            $result = $result->merge(
                Product::with('category')
                    ->where('category_id', $categoryId)
                    ->orderByDesc('terjual')->limit($max)->get()
            );
        }

        if ($result->unique('id')->count() < $max) {
            $result = $result->merge(
                Product::with('category')->tersedia()
                    ->orderByDesc('terjual')->limit($max)->get()
            );
        }

        return $result->unique('id')->take($max)->values();
    }

    /**
     * FR-19: hanya ID yang benar-benar ada (dan aktif) di database yang ditampilkan.
     * Urutan mengikuti urutan dari LLM.
     */
    public function findValid(array $ids, int $max = 4): Collection
    {
        $ids = array_slice(array_values(array_unique(array_map('intval', $ids))), 0, $max);
        if (! $ids) {
            return collect();
        }

        $products = Product::with('category')->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)->map(fn (int $id) => $products->get($id))->filter()->values();
    }

    /** Ringkasan produk untuk PromptBuilder. */
    public function toPromptRows(Collection $products): array
    {
        return $products->map(fn (Product $p) => [
            'id'       => $p->id,
            'name'     => $p->nama,
            'category' => $p->category?->nama,
            'price'    => $p->harga,
            'stock'    => $p->stok,
        ])->all();
    }

    /** Kartu produk yang dikirim ke frontend (FR-21: tombol Lihat Detail & Tambah ke Keranjang). */
    public function toCards(Collection $products, ?string $label = null): array
    {
        $detailUrl = config('chatbot.urls.product_detail', '/katalog/{slug}');

        return $products->map(fn (Product $p) => [
            'id'       => $p->id,
            'name'     => $p->nama,
            'category' => $p->category?->nama,
            'price'    => $p->harga,
            'price_label' => 'Rp'.number_format($p->harga, 0, ',', '.'),
            'stock'    => $p->stok,
            'image'    => $this->imageUrl($p->gambar),
            'url'      => url(str_replace('{slug}', $p->slug, $detailUrl)),
            'label'    => $label,
        ])->all();
    }

    private function base(?int $categoryId): Builder
    {
        return Product::with('category')
            ->tersedia()
            ->when($categoryId, fn (Builder $q) => $q->where('category_id', $categoryId));
    }

    private function imageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $base = config('chatbot.image_base_url');

        return $base ? rtrim($base, '/').'/'.ltrim($path, '/') : asset($path);
    }
}
