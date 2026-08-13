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
        Schema::table('pesanans', function (Blueprint $table) {
            $table->string('kode_pengambilan', 6)->nullable()->after('catatan');
            $table->timestamp('siap_diambil_at')->nullable()->after('kode_pengambilan');
            $table->timestamp('diambil_at')->nullable()->after('siap_diambil_at');
        });

        Schema::table('pesanans', function (Blueprint $table) {
            $table->enum('status', ['pending', 'diproses', 'dikirim', 'tiba', 'siap_diambil', 'selesai', 'dibatalkan'])
                ->default('pending')
                ->change();
        });

        Schema::table('pesanan_trackings', function (Blueprint $table) {
            $table->enum('status', ['pending', 'diproses', 'dikirim', 'tiba', 'siap_diambil', 'selesai', 'dibatalkan'])
                ->default('pending')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pesanans', function (Blueprint $table) {
            $table->dropColumn(['kode_pengambilan', 'siap_diambil_at', 'diambil_at']);
        });

        Schema::table('pesanans', function (Blueprint $table) {
            $table->enum('status', ['pending', 'diproses', 'dikirim', 'tiba', 'selesai', 'dibatalkan'])
                ->default('pending')
                ->change();
        });

        Schema::table('pesanan_trackings', function (Blueprint $table) {
            $table->enum('status', ['pending', 'diproses', 'dikirim', 'tiba', 'selesai', 'dibatalkan'])
                ->default('pending')
                ->change();
        });
    }
};
