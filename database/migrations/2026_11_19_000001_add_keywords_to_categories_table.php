<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kata kunci kategori untuk chatbot, mis. "pulpen,bolpen,pena" → Alat Tulis.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->text('keywords')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('keywords');
        });
    }
};
