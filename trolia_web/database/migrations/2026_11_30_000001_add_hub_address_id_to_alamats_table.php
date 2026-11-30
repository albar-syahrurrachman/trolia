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
        if (Schema::hasTable('alamats') && ! Schema::hasColumn('alamats', 'hub_address_id')) {
            Schema::table('alamats', function (Blueprint $table) {
                $table->unsignedBigInteger('hub_address_id')->nullable()->after('user_id')->index();
                $table->string('patokan')->nullable()->after('alamat_lengkap');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('alamats') && Schema::hasColumn('alamats', 'hub_address_id')) {
            Schema::table('alamats', function (Blueprint $table) {
                $table->dropColumn(['hub_address_id', 'patokan']);
            });
        }
    }
};
