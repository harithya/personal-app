<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\WhatsApp\TemplateService;
use Illuminate\Database\Seeder;

class WhatsAppMessageTemplateSeeder extends Seeder
{
    public function run(TemplateService $templates): void
    {
        User::query()->each(
            fn (User $user) => $templates->ensureDefaultsForUser($user),
        );
    }
}
