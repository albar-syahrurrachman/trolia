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
        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn(['tipe', 'judul', 'subtitle', 'warna_awal', 'warna_akhir', 'link_url']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->enum('tipe', ['gambar', 'teks'])->default('gambar');
            $table->string('judul')->nullable();
            $table->string('subtitle')->nullable();
            $table->string('warna_awal')->nullable();
            $table->string('warna_akhir')->nullable();
            $table->string('link_url')->nullable();
        });
    }
};
