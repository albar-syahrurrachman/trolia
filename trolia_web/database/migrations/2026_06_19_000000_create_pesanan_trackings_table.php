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
        Schema::create('pesanan_trackings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pesanan_id');
            $table->enum('status', ['pending', 'diproses', 'dikirim', 'selesai', 'dibatalkan']);
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->foreign('pesanan_id')
                ->references('id')
                ->on('pesanans')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pesanan_trackings');
    }
};
