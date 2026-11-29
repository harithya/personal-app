<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateProfileRequest;
use App\Services\Settings\ProfileService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(private readonly ProfileService $profiles) {}

    public function edit(): Response
    {
        return Inertia::render('Settings/Index', [
            'tab' => 'profile',
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var array{name: string, email: string} $attributes */
        $attributes = $request->validated();

        $this->profiles->update($request->user(), $attributes);

        return redirect()->route('settings.profile')->with('status', 'profile-updated');
    }
}
