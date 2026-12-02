<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Asal item (web / chatbot) supaya pesanan bisa dihitung per sumber di dashboard admin.
     */
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->string('sumber')->default('web');
        });

        Schema::table('print_jobs', function (Blueprint $table) {
            $table->string('sumber')->default('web');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropColumn('sumber');
        });

        Schema::table('print_jobs', function (Blueprint $table) {
            $table->dropColumn('sumber');
        });
    }
};
