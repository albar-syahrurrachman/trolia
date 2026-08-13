<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('foto_ktp')->nullable()->after('foto_profil');
            $table->string('nama_toko')->nullable()->after('foto_ktp');
            $table->text('lokasi_mitra')->nullable()->after('nama_toko');
            $table->string('foto_toko')->nullable()->after('lokasi_mitra');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['foto_ktp', 'nama_toko', 'lokasi_mitra', 'foto_toko']);
        });
    }
};
