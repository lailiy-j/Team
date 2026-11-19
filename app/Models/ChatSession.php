<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Sesi percakapan chatbot (SDD tabel chat_sessions).
 * Guest: user_id = null, dikenali dari cookie session_token.
 */
class ChatSession extends Model
{
    protected $fillable = ['user_id', 'session_token', 'form_state'];

    protected $casts = [
        'form_state' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    /** Judul untuk daftar riwayat: pesan pertama pengguna. */
    public function title(): string
    {
        $first = $this->messages()->where('sender', 'user')->oldest('id')->value('message');

        return $first ? mb_strimwidth($first, 0, 40, '…') : 'Percakapan baru';
    }
}
