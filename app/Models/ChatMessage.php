<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu pesan dalam sesi chatbot (SDD tabel chat_messages).
 * sender: user | bot — source: rule | llm | fallback
 * meta (tambahan): product_ids & label, supaya kartu produk bisa ditampilkan ulang.
 */
class ChatMessage extends Model
{
    public const UPDATED_AT = null;   // tabel hanya punya created_at

    protected $fillable = ['chat_session_id', 'sender', 'message', 'intent', 'source', 'meta'];

    protected $casts = [
        'meta' => 'array',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(ChatSession::class, 'chat_session_id');
    }
}
