<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            $table->decimal('harga_diskon', 10, 2)->nullable()->after('harga');
            $table->boolean('diskon_aktif')->default(false)->after('harga_diskon');
        });
    }

    public function down(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            $table->dropColumn(['harga_diskon', 'diskon_aktif']);
        });
    }
};
