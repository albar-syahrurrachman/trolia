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
            $table->dropForeign(['user_id']);
        });

        Schema::table('pesanans', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->string('nama_pembeli_manual')->nullable()->after('user_id');
            $table->foreignId('dibuat_oleh_admin_id')->nullable()->after('nama_pembeli_manual')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pesanans', function (Blueprint $table) {
            $table->dropForeign(['dibuat_oleh_admin_id']);
            $table->dropColumn('dibuat_oleh_admin_id');
            $table->dropColumn('nama_pembeli_manual');
        });

        Schema::table('pesanans', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('pesanans', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }
};
