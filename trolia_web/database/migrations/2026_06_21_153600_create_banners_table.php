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
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->enum('tipe', ['gambar', 'teks'])->default('gambar');
            $table->string('judul')->nullable();
            $table->string('subtitle')->nullable();
            $table->string('gambar')->nullable();
            $table->string('warna_awal')->nullable();
            $table->string('warna_akhir')->nullable();
            $table->string('link_url')->nullable();
            $table->integer('urutan')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
