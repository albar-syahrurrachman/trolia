<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->enum('jenis', ['produk_tertentu', 'total_produk', 'ongkir']);
            $table->enum('tipe_nilai', ['persen', 'nominal']);
            $table->decimal('nilai', 10, 2);
            $table->decimal('maksimal_potongan', 10, 2)->nullable();
            $table->decimal('minimal_belanja', 10, 2)->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_berakhir')->nullable();
            $table->unsignedInteger('limit_per_user')->default(1);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
