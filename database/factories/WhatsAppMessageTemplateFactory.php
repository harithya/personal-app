<?php

namespace Database\Factories;

use App\Models\WhatsAppMessageTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Auth;

/**
 * @extends Factory<WhatsAppMessageTemplate>
 */
class WhatsAppMessageTemplateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => Auth::id(),
            'name' => fake()->unique()->words(2, true),
            'shortcut' => fake()->unique()->lexify('?????'),
            'body' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
