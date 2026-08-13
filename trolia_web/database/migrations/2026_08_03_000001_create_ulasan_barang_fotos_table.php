<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ulasan_barang_fotos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ulasan_barang_id');
            $table->string('foto_path', 255);
            $table->integer('file_size');
            $table->string('original_filename', 255);
            $table->timestamps();

            $table->foreign('ulasan_barang_id')
                ->references('id')
                ->on('ulasan_barangs')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ulasan_barang_fotos');
    }
};
