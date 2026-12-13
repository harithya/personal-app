<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contact_status_id')->nullable()->constrained('contact_statuses')->nullOnDelete();
            $table->foreignId('contact_organization_id')->nullable()->constrained('contact_organizations')->nullOnDelete();
            $table->string('name', 120);
            $table->string('phone', 40)->nullable();
            $table->string('phone_normalized', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('avatar_url')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'phone_normalized']);
            $table->index(['user_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
