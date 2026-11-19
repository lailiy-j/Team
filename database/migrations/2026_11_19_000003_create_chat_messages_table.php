<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Tabel chat_messages (SDD 5.2.14) + kolom tambahan `meta` untuk menampilkan ulang kartu produk. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_session_id')->constrained()->cascadeOnDelete();
            $table->string('sender', 10);              // 'user' | 'bot'
            $table->text('message');
            $table->string('intent', 30)->nullable();  // CHEAP, EXPENSIVE, ...
            $table->string('source', 10)->nullable();  // 'rule' | 'llm' | 'fallback'
            $table->jsonb('meta')->nullable();         // {"product_ids": [...], "label": "..."}
            $table->timestamp('created_at')->useCurrent();

            $table->index(['chat_session_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
    }
};
