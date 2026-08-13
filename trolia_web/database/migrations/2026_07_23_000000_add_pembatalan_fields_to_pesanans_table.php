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
            $table->string('alasan_pembatalan')->nullable()->after('catatan');
            $table->string('dibatalkan_oleh')->nullable()->after('alasan_pembatalan');
            $table->timestamp('dibatalkan_at')->nullable()->after('dibatalkan_oleh');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pesanans', function (Blueprint $table) {
            $table->dropColumn(['alasan_pembatalan', 'dibatalkan_oleh', 'dibatalkan_at']);
        });
    }
};
