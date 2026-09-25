<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayarans', function (Blueprint $table) {
            $table->string('metode', 50)->default('cash')->change();
        });

        Schema::table('pesanans', function (Blueprint $table) {
            $table->string('metode', 50)->nullable()->after('status');
            $table->string('metode_pembayaran', 50)->nullable()->after('metode');
        });
    }

    public function down(): void
    {
        Schema::table('pesanans', function (Blueprint $table) {
            $table->dropColumn(['metode', 'metode_pembayaran']);
        });

        Schema::table('pembayarans', function (Blueprint $table) {
            $table->enum('metode', ['cash', 'transfer'])->default('cash')->change();
        });
    }
};
