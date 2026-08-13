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
            $table->enum('role_pembeli_manual', ['pelanggan', 'mitra'])->nullable()->after('nama_pembeli_manual');
            $table->string('whatsapp_pembeli_manual')->nullable()->after('role_pembeli_manual');
            $table->string('email_pembeli_manual')->nullable()->after('whatsapp_pembeli_manual');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pesanans', function (Blueprint $table) {
            $table->dropColumn(['role_pembeli_manual', 'whatsapp_pembeli_manual', 'email_pembeli_manual']);
        });
    }
};
