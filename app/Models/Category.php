<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Category extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'slug',
        'kode',
        'keywords',
    ];

    protected static function booted(): void
    {
        static::creating(function (Category $category) {
            $category->slug ??= Str::slug($category->nama);
        });

        // Chatbot menyimpan daftar kategori + kata kunci di cache 10 menit
        static::saved(fn () => Cache::forget('chatbot.categories'));
        static::deleted(fn () => Cache::forget('chatbot.categories'));
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
