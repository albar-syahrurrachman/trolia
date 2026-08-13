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
        Schema::table('notifications', function (Blueprint $table) {
            $table->string('kategori_info')->nullable()->after('type');
            $table->string('versi_aplikasi')->nullable()->after('kategori_info');
            $table->string('link_download')->nullable()->after('versi_aplikasi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropColumn(['kategori_info', 'versi_aplikasi', 'link_download']);
        });
    }
};
