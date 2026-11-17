<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Ambil nilai pengaturan, mis. Setting::nilai('tarif_cetak_bw', 200).
     */
    public static function nilai(string $key, mixed $default = null): mixed
    {
        return static::find($key)?->value ?? $default;
    }

    /**
     * Tarif cetak per halaman: ['bw' => 200, 'warna' => 1000].
     *
     * @return array<string, int>
     */
    public static function tarifCetak(): array
    {
        return [
            'bw'    => (int) static::nilai('tarif_cetak_bw', 200),
            'warna' => (int) static::nilai('tarif_cetak_warna', 1000),
        ];
    }
}
