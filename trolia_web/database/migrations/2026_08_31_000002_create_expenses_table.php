<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_category_id')->constrained('expense_categories')->onDelete('cascade');
            $table->foreignId('product_id')->nullable()->constrained('barangs')->nullOnDelete();
            $table->date('tanggal');
            $table->integer('qty')->nullable();
            $table->decimal('harga_satuan', 15, 2)->nullable();
            $table->decimal('total_pengeluaran', 15, 2);
            $table->text('catatan')->nullable();
            $table->string('bukti_foto')->nullable();
            $table->foreignId('input_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
