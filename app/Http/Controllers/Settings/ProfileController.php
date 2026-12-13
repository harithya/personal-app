<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateProfileRequest;
use App\Services\Settings\ProfileService;
use App\Support\S3Url;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(private readonly ProfileService $profiles) {}

    public function edit(): Response
    {
        return Inertia::render('Settings/Profile');
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var array{name: string, email: string, avatar_url?: string|null} $attributes */
        $attributes = $request->validated();

        if (array_key_exists('avatar_url', $attributes)) {
            $attributes['avatar_url'] = S3Url::strip($attributes['avatar_url']);
        }

        $this->profiles->update($request->user(), $attributes);

        return redirect()->route('app.settings.profile')->with('status', 'profile-updated');
    }
}
