<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! $this->supportsFullText()) {
            return;
        }

        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->fullText('body');
        });

        Schema::table('contact_notes', function (Blueprint $table) {
            $table->fullText('body');
        });
    }

    public function down(): void
    {
        if (! $this->supportsFullText()) {
            return;
        }

        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->dropFullText(['body']);
        });

        Schema::table('contact_notes', function (Blueprint $table) {
            $table->dropFullText(['body']);
        });
    }

    private function supportsFullText(): bool
    {
        return in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb', 'pgsql'], true);
    }
};
