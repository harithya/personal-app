<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Repositories\Auth\UserRepository;
use App\Services\WhatsApp\LabelService;
use App\Services\WhatsApp\TemplateService;
use Illuminate\Support\Facades\Auth;

class AuthService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly LabelService $labels,
        private readonly TemplateService $templates,
    ) {}

    public function attempt(string $email, string $password): bool
    {
        return Auth::attempt(['email' => $email, 'password' => $password]);
    }

    /**
     * @param  array{name: string, email: string, password: string}  $attributes
     */
    public function register(array $attributes): User
    {
        $user = $this->users->create($attributes);

        $this->labels->ensureDefaultsForUser($user);
        $this->templates->ensureDefaultsForUser($user);

        Auth::login($user);

        return $user;
    }
}
