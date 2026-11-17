<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'whatsapp',
        'notif_wa',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'notif_wa' => 'boolean',
        ];
    }

    /**
     * Check whether the user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function printJobs(): HasMany
    {
        return $this->hasMany(PrintJob::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Jumlah barang di keranjang (untuk badge navbar).
     */
    public function jumlahKeranjang(): int
    {
        return (int) $this->cartItems()->sum('qty') + $this->printJobs()->diKeranjang()->count();
    }

    /**
     * Aturan validasi email: format + (kalau aktif) domain harus benar-benar ada.
     */
    public static function emailRule(): string
    {
        return config('auth.email_dns_check') ? 'email:rfc,dns' : 'email:rfc';
    }

    /**
     * Inisial untuk avatar, mis. "Ainun Rara" → "AR", "ainun" → "AI".
     */
    public function getInisialAttribute(): string
    {
        $kata = preg_split('/\s+/', trim($this->name));

        $inisial = count($kata) > 1
            ? mb_substr($kata[0], 0, 1) . mb_substr($kata[1], 0, 1)
            : mb_substr($kata[0], 0, 2);

        return mb_strtoupper($inisial);
    }

    /**
     * Email yang disamarkan untuk ditampilkan, mis. "ainun•••@gmail.com".
     */
    public function getEmailSamaranAttribute(): string
    {
        [$nama, $domain] = array_pad(explode('@', $this->email, 2), 2, '');

        return mb_substr($nama, 0, min(5, max(1, mb_strlen($nama) - 2))) . '•••@' . $domain;
    }
}
