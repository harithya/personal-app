<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\Auth\AuthService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class RegisterController extends Controller
{
    public function __construct(private readonly AuthService $service) {}

    public function create(): Response
    {
        abort_unless(config('app.registration_enabled'), 404);

        return Inertia::render('Auth/Register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        abort_unless(config('app.registration_enabled'), 404);

        $this->service->register($request->safe()->only(['name', 'email', 'password']));

        $request->session()->regenerate();

        return redirect()->route('app.dashboard');
    }
}
