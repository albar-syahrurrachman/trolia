<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ulasan_barangs', function (Blueprint $table) {
            $table->foreignId('pesanan_id')->nullable()->after('user_id')->constrained('pesanans')->onDelete('cascade');
            $table->unique(['pesanan_id', 'barang_id'], 'unique_ulasan_per_pesanan_barang');
        });
    }

    public function down(): void
    {
        Schema::table('ulasan_barangs', function (Blueprint $table) {
            $table->dropUnique('unique_ulasan_per_pesanan_barang');
            $table->dropForeign(['pesanan_id']);
            $table->dropColumn('pesanan_id');
        });
    }
};
