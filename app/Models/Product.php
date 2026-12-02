<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Product extends Model
{
    /**
     * The attributes that are mass assignable.
     * 'sku' & 'slug' sengaja tidak dimasukkan: dibuat otomatis saat produk dibuat.
     *
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'nama',
        'harga',
        'satuan',
        'stok',
        'terjual',
        'best',
        'deskripsi',
        'gambar',
        'spesifikasi',
        'warna',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'stok' => 'integer',
            'terjual' => 'integer',
            'best' => 'boolean',
            'spesifikasi' => 'array',
            'warna' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            $product->slug ??= static::uniqueSlug($product->nama);
            $product->sku ??= static::nextSku($product->category_id);
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('urutan');
    }

    /**
     * Produk yang ditandai Best Seller oleh admin.
     */
    public function scopeBestSeller(Builder $query): void
    {
        $query->where('best', true);
    }

    /**
     * Produk yang stoknya masih ada.
     */
    public function scopeTersedia(Builder $query): void
    {
        $query->where('stok', '>', 0);
    }

    /**
     * Label jumlah terjual untuk tampilan, mis. 283 → "280+", 7 → "7".
     */
    public function getTerjualLabelAttribute(): string
    {
        return $this->terjual < 10
            ? (string) $this->terjual
            : (intdiv($this->terjual, 10) * 10) . '+';
    }

    /**
     * Slug unik dari nama, mis. "pulpen-gel-05-mm", "pulpen-gel-05-mm-2".
     */
    protected static function uniqueSlug(string $nama): string
    {
        $base = Str::slug($nama);
        $slug = $base;

        for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    /**
     * SKU berikutnya per kategori, mis. AT-001, AT-002.
     */
    protected static function nextSku(int $categoryId): string
    {
        $kode = Category::findOrFail($categoryId)->kode;

        $last = static::where('sku', 'like', "{$kode}-%")
            ->pluck('sku')
            ->map(fn (string $sku) => (int) Str::afterLast($sku, '-'))
            ->max() ?? 0;

        return sprintf('%s-%03d', $kode, $last + 1);
    }
}
