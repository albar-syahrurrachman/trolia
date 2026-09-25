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
        Schema::table('barangs', function (Blueprint $table) {
            if (Schema::hasColumn('barangs', 'harga_mitra') && !Schema::hasColumn('barangs', 'harga_silver')) {
                $table->renameColumn('harga_mitra', 'harga_silver');
            }

            if (Schema::hasColumn('barangs', 'harga_karyawan') && !Schema::hasColumn('barangs', 'harga_gold')) {
                $table->renameColumn('harga_karyawan', 'harga_gold');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'member_tier')) {
                $table->enum('member_tier', ['bronze', 'silver', 'gold'])
                    ->nullable()
                    ->default('bronze')
                    ->after('free_ongkir');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'member_tier')) {
                $table->dropColumn('member_tier');
            }
        });

        Schema::table('barangs', function (Blueprint $table) {
            if (Schema::hasColumn('barangs', 'harga_silver') && !Schema::hasColumn('barangs', 'harga_mitra')) {
                $table->renameColumn('harga_silver', 'harga_mitra');
            }

            if (Schema::hasColumn('barangs', 'harga_gold') && !Schema::hasColumn('barangs', 'harga_karyawan')) {
                $table->renameColumn('harga_gold', 'harga_karyawan');
            }
        });
    }
};
