<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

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
     * Path gambar QRIS toko untuk asset(): hasil unggahan admin, atau file
     * public/images/qris-toko.png kalau ada, atau null (checkout menampilkan QR contoh).
     */
    public static function qrisToko(): ?string
    {
        // Disimpan sebagai path di disk 'public', mis. "qris/abc.png" → asset('storage/qris/abc.png')
        $path = static::nilai('qris_toko');
        if ($path && Storage::disk('public')->exists($path)) {
            return 'storage/' . $path;
        }

        return file_exists(public_path('images/qris-toko.png')) ? 'images/qris-toko.png' : null;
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
