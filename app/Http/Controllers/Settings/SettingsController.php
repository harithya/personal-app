<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Settings/Overview');
    }

    public function appearance(): Response
    {
        return Inertia::render('Settings/Appearance');
    }

    public function notifications(): Response
    {
        return Inertia::render('Settings/Notifications');
    }
}
