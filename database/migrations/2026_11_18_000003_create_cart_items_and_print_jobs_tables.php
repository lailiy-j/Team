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
        // Produk di keranjang (per pengguna)
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('qty');
            $table->string('warna')->nullable();
            $table->timestamps();
        });

        // Pesanan cetak: order_id NULL = masih di keranjang, terisi = sudah di-checkout
        Schema::create('print_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('file_path');                     // storage private
            $table->string('file_nama');                     // nama file asli dari pelanggan
            $table->string('jenis');                         // bw | warna
            $table->string('ukuran');                        // A4 | F4 / Folio | A3
            $table->string('halaman');                       // mis. "1-5, 8, 11-13"
            $table->unsignedInteger('jumlah_halaman');
            $table->unsignedInteger('salinan');
            $table->string('catatan')->nullable();
            $table->unsignedInteger('tarif');                // tarif per halaman saat diajukan
            $table->unsignedInteger('harga');                // jumlah_halaman × salinan × tarif
            $table->string('status_cetak')->default('baru'); // baru → dicetak → siap → selesai
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('print_jobs');
        Schema::dropIfExists('cart_items');
    }
};
