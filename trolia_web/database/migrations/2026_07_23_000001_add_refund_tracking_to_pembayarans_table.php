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
        Schema::table('pembayarans', function (Blueprint $table) {
            $table->enum('status_refund', ['tidak_perlu', 'perlu_refund', 'sudah_direfund'])
                ->default('tidak_perlu')
                ->after('bukti_transfer');
            $table->text('catatan_refund')->nullable()->after('status_refund');
            $table->timestamp('direfund_at')->nullable()->after('catatan_refund');
            $table->foreignId('direfund_oleh')->nullable()->after('direfund_at')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pembayarans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('direfund_oleh');
            $table->dropColumn(['status_refund', 'catatan_refund', 'direfund_at', 'direfund_oleh']);
        });
    }
};
