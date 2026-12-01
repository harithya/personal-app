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
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->boolean('is_starred')->default(false)->after('status');
            $table->timestamp('starred_at')->nullable()->after('is_starred');

            $table->index(['whatsapp_chat_id', 'is_starred']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->dropIndex(['whatsapp_chat_id', 'is_starred']);
            $table->dropColumn(['is_starred', 'starred_at']);
        });
    }
};
