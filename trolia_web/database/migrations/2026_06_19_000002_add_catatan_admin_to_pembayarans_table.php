<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayarans', function (Blueprint $table) {
            // Ubah bukti_transfer agar bisa menyimpan path file (sudah string, jadi aman)
            // Tambah kolom catatan_admin untuk keperluan verifikasi manual (opsional tapi berguna)
            $table->text('catatan_admin')->nullable()->after('bukti_transfer');
        });
    }

    public function down(): void
    {
        Schema::table('pembayarans', function (Blueprint $table) {
            $table->dropColumn('catatan_admin');
        });
    }
};