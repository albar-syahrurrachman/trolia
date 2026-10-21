<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE pesanans MODIFY role_pembeli_manual ENUM('pelanggan', 'mitra', 'karyawan') NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE pesanans MODIFY role_pembeli_manual ENUM('pelanggan', 'mitra') NULL");
    }
};