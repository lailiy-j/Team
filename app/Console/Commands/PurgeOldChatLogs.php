<?php

namespace App\Console\Commands;

use App\Models\ChatSession;
use Illuminate\Console\Command;

/**
 * Hapus log percakapan yang lebih lama dari 90 hari (SDD 8, UU PDP).
 * Pesan ikut terhapus karena chat_messages ON DELETE CASCADE.
 *
 * Manual : php artisan chatbot:purge
 * Otomatis: dijadwalkan di routes/console.php (lihat PANDUAN-CHATBOT.md)
 */
class PurgeOldChatLogs extends Command
{
    protected $signature = 'chatbot:purge {--days= : Batas umur log (default dari config)}';

    protected $description = 'Hapus log percakapan chatbot yang lebih lama dari batas retensi';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: config('chatbot.retention_days', 90));

        $deleted = ChatSession::where('updated_at', '<', now()->subDays($days))->delete();

        $this->info("{$deleted} sesi chatbot lebih lama dari {$days} hari dihapus.");

        return self::SUCCESS;
    }
}
