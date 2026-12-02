<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('nama');
            $table->string('slug')->unique();
            $table->string('sku')->unique();           // dibuat otomatis oleh model
            $table->unsignedInteger('harga');          // rupiah, tanpa desimal
            $table->string('satuan')->default('pcs');
            $table->unsignedInteger('stok')->default(0);
            $table->unsignedInteger('terjual')->default(0);
            $table->boolean('best')->default(false)->index(); // ditandai admin, acuan AI chatbot
            $table->text('deskripsi')->nullable();
            $table->string('gambar')->nullable();      // foto utama
            $table->json('spesifikasi')->nullable();   // {"Merek": "...", "Ukuran": "..."}
            $table->json('warna')->nullable();         // [{"nama": "Hitam", "kode": "#1f1f1f"}]
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
