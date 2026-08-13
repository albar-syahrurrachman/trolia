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
        Schema::table('kurir_pengirimen', function (Blueprint $table) {
            $table->enum('status', ['menunggu_konfirmasi', 'diterima', 'ditolak', 'menuju_lokasi', 'tiba', 'selesai'])
                ->default('menunggu_konfirmasi')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kurir_pengirimen', function (Blueprint $table) {
            $table->enum('status', ['menuju_lokasi', 'tiba', 'selesai'])
                ->default('menuju_lokasi')
                ->change();
        });
    }
};
