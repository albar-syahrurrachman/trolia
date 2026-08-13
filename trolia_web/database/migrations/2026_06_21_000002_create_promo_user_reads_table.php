<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_user_reads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('notifikasi_promo_id');
            $table->timestamp('read_at')->useCurrent();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->foreign('notifikasi_promo_id')
                ->references('id')
                ->on('notifikasi_promos')
                ->onDelete('cascade');

            // Satu user hanya boleh punya satu record "read" per promo
            $table->unique(['user_id', 'notifikasi_promo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_user_reads');
    }
};