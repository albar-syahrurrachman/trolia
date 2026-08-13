<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->string('gambar')->nullable()->after('pesan');
            $table->unsignedBigInteger('reply_to_id')->nullable()->after('gambar');
            $table->foreign('reply_to_id')->references('id')->on('chat_messages')->onDelete('set null');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropForeign(['reply_to_id']);
            $table->dropColumn(['gambar', 'reply_to_id', 'deleted_at']);
        });
    }
};