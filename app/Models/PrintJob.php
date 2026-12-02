<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrintJob extends Model
{
    public const JENIS = [
        'bw'    => 'Hitam-putih',
        'warna' => 'Berwarna',
    ];

    public const UKURAN = ['A4', 'F4 / Folio', 'A3'];

    // Antrian cetak admin (kanban): baru → dicetak → siap → selesai (diambil pelanggan)
    public const BARU = 'baru';
    public const DICETAK = 'dicetak';
    public const SIAP = 'siap';
    public const SELESAI = 'selesai';

    /** Langkah berikutnya yang boleh dari setiap kolom */
    public const LANJUT = [
        self::BARU    => self::DICETAK,
        self::DICETAK => self::SIAP,
        self::SIAP    => self::SELESAI,
    ];

    /** Format teks halaman, mis. "1-5, 8, 11-13" */
    public const POLA_HALAMAN = '/^\s*\d+\s*(-\s*\d+\s*)?(,\s*\d+\s*(-\s*\d+\s*)?)*$/';

    /**
     * The attributes that are mass assignable.
     * 'harga', 'tarif', 'jumlah_halaman' sengaja tidak masuk: selalu dihitung di server.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'file_path',
        'file_nama',
        'jenis',
        'ukuran',
        'halaman',
        'salinan',
        'catatan',
        'sumber',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah_halaman' => 'integer',
            'salinan' => 'integer',
            'tarif' => 'integer',
            'harga' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Pesanan cetak yang masih di keranjang (belum di-checkout).
     */
    public function scopeDiKeranjang(Builder $query): void
    {
        $query->whereNull('order_id');
    }

    /**
     * Antrian cetak admin: hanya dari pesanan yang pembayarannya sudah diverifikasi.
     */
    public function scopeDiAntrian(Builder $query): void
    {
        $query->whereIn('status_cetak', [self::BARU, self::DICETAK, self::SIAP])
            ->whereHas('order', fn (Builder $o) => $o->whereIn('status', [Order::DIPROSES, Order::SIAP]));
    }

    /**
     * Hitung jumlah halaman dari teks, mis. "1-5, 8, 11-13" → 9.
     * Rentang terbalik ("5-1") dihitung sama dengan "1-5".
     */
    public static function hitungHalaman(string $teks): int
    {
        $total = 0;

        foreach (explode(',', $teks) as $bagian) {
            $angka = array_map('intval', array_map('trim', explode('-', $bagian)));
            $total += count($angka) === 2 ? abs($angka[1] - $angka[0]) + 1 : 1;
        }

        return $total;
    }

    /**
     * Nomor halaman terbesar yang diminta, mis. "1-5, 8, 30-12" → 30.
     */
    public static function halamanTerbesar(string $teks): int
    {
        preg_match_all('/\d+/', $teks, $m);

        return (int) max([0, ...array_map('intval', $m[0])]);
    }

    /**
     * Hitung ulang tarif & harga dari tarif toko saat ini.
     */
    public function hitungHarga(): void
    {
        $this->jumlah_halaman = static::hitungHalaman($this->halaman);
        $this->tarif = Setting::tarifCetak()[$this->jenis];
        $this->harga = $this->jumlah_halaman * $this->salinan * $this->tarif;
    }

    /**
     * Ringkasan untuk keranjang / nota, mis. "Hitam-putih · A4 · Hal. 1-24 · 2 salinan".
     */
    public function getDetailAttribute(): string
    {
        $detail = self::JENIS[$this->jenis] . ' · ' . $this->ukuran . ' · Hal. ' . $this->halaman . ' · ' . $this->salinan . ' salinan';

        return $this->catatan ? $detail . ' · Catatan: "' . $this->catatan . '"' : $detail;
    }
}
