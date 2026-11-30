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
            $table->string('reply_to_message_id')->nullable()->after('body');
            $table->string('reply_to_sender_jid')->nullable()->after('reply_to_message_id');
            $table->text('reply_to_body')->nullable()->after('reply_to_sender_jid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->dropColumn(['reply_to_message_id', 'reply_to_sender_jid', 'reply_to_body']);
        });
    }
};
