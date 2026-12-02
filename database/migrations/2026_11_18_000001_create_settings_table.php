<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Pengaturan toko sederhana (key → value), mis. tarif cetak per halaman.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('value');
            $table->timestamps();
        });

        // Tarif awal (sementara, sesuaikan dengan harga toko)
        DB::table('settings')->insert([
            ['key' => 'tarif_cetak_bw',    'value' => '200',  'created_at' => now(), 'updated_at' => now()],
            ['key' => 'tarif_cetak_warna', 'value' => '1000', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
