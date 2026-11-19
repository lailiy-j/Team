<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Order extends Model
{
    // Alur: Menunggu Verifikasi → Diproses → Siap Diambil → Selesai, atau Ditolak
    public const MENUNGGU = 'menunggu_verifikasi';
    public const DIPROSES = 'diproses';
    public const SIAP = 'siap_diambil';
    public const SELESAI = 'selesai';
    public const DITOLAK = 'ditolak';

    public const LABEL = [
        self::MENUNGGU => 'Menunggu Verifikasi',
        self::DIPROSES => 'Diproses',
        self::SIAP     => 'Siap Diambil',
        self::SELESAI  => 'Selesai',
        self::DITOLAK  => 'Ditolak',
    ];

    /** Status yang boleh dipilih admin setelah pembayaran diverifikasi */
    public const STATUS_ADMIN = [self::DIPROSES, self::SIAP, self::SELESAI];

    /**
     * The attributes that are mass assignable.
     * 'kode', 'status', 'total' sengaja tidak masuk: diatur oleh alur, bukan dari form.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'nama',
        'whatsapp',
        'catatan',
        'sumber',
        'bukti_path',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total' => 'integer',
            'verified_at' => 'datetime',
            'selesai_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function printJobs(): HasMany
    {
        return $this->hasMany(PrintJob::class);
    }

    /**
     * Pesanan yang masih berjalan (belum selesai / ditolak).
     */
    public function scopeAktif(Builder $query): void
    {
        $query->whereIn('status', [self::MENUNGGU, self::DIPROSES, self::SIAP]);
    }

    /**
     * Angka badge sidebar admin: pesanan menunggu verifikasi & file cetak yang belum siap.
     *
     * @return array{pesanan: int, cetak: int}
     */
    public static function badgeAdmin(): array
    {
        return [
            'pesanan' => static::where('status', self::MENUNGGU)->count(),
            'cetak'   => PrintJob::diAntrian()->whereIn('status_cetak', [PrintJob::BARU, PrintJob::DICETAK])->count(),
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::LABEL[$this->status] ?? $this->status;
    }

    /**
     * Nomor tahap untuk progress bar FE: 0 Menunggu, 2 Diproses (1 Dibayar sudah lewat), 3 Siap, 4 Selesai.
     */
    public function getTahapAttribute(): int
    {
        return match ($this->status) {
            self::DIPROSES => 2,
            self::SIAP     => 3,
            self::SELESAI  => 4,
            default        => 0,
        };
    }

    public function sudahDiverifikasi(): bool
    {
        return in_array($this->status, self::STATUS_ADMIN, true);
    }

    /**
     * Ringkasan isi, mis. "3 produk + cetak".
     */
    public function getRingkasanAttribute(): string
    {
        $produk = $this->items->sum('qty');
        $cetak = $this->printJobs->count();

        return collect([
            $produk ? $produk . ' produk' : null,
            $cetak ? ($cetak > 1 ? $cetak . ' cetak' : 'cetak') : null,
        ])->filter()->implode(' + ') ?: '-';
    }

    /**
     * Terbitkan Order ID unik: AM-YYMMDD-XXXX (XXXX = nomor urut berjalan).
     * Dicoba ulang kalau bentrok dengan verifikasi lain di waktu yang sama.
     */
    public function terbitkanKode(): string
    {
        for ($percobaan = 0; $percobaan < 5; $percobaan++) {
            $terakhir = static::whereNotNull('kode')->pluck('kode')
                ->map(fn (string $kode) => (int) Str::afterLast($kode, '-'))
                ->max() ?? 0;

            $this->kode = sprintf('AM-%s-%04d', now()->format('ymd'), $terakhir + 1);

            try {
                // Savepoint: kalau bentrok, hanya bagian ini yang dibatalkan (penting di PostgreSQL)
                DB::transaction(fn () => $this->save());

                return $this->kode;
            } catch (UniqueConstraintViolationException) {
                // nomor sudah dipakai pesanan lain, coba nomor berikutnya
            }
        }

        throw new \RuntimeException('Gagal menerbitkan Order ID, coba lagi.');
    }
}
