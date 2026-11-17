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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('kode')->nullable()->unique();   // Order ID AM-YYMMDD-XXXX, terbit saat diverifikasi
            $table->string('nama');
            $table->string('whatsapp', 20);
            $table->string('catatan')->nullable();
            $table->string('sumber')->default('web');        // web | chatbot
            $table->string('status')->default('menunggu_verifikasi')->index();
            $table->unsignedInteger('total');                // dihitung ulang di server saat checkout
            $table->string('bukti_path');                    // bukti QRIS, disimpan di storage private
            $table->string('alasan_tolak')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            // Disalin saat checkout supaya nota tidak berubah kalau produk diedit
            $table->string('nama');
            $table->string('warna')->nullable();
            $table->unsignedInteger('harga');
            $table->unsignedInteger('qty');
            $table->unsignedInteger('subtotal');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
