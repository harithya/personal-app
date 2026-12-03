<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdatePasswordRequest;
use App\Services\Settings\PasswordService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PasswordController extends Controller
{
    public function __construct(private readonly PasswordService $passwords) {}

    public function edit(): Response
    {
        return Inertia::render('Settings/Password');
    }

    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $this->passwords->update($request->user(), $request->string('password')->toString());

        return redirect()->route('app.settings.password')->with('status', 'password-updated');
    }
}
