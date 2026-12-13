<?php

namespace App\Http\Middleware;

use App\Models\WhatsAppDevice;
use App\Services\WhatsApp\DeviceService;
use App\Support\S3Url;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'registrationEnabled' => (bool) config('app.registration_enabled'),
            'auth' => [
                'user' => fn () => $request->user() === null
                    ? null
                    : [
                        ...$request->user()->toArray(),
                        'avatar_url' => S3Url::sign($request->user()->avatar_url),
                    ],
            ],
            'sidebarDevices' => fn (): array => $request->user() === null
                ? []
                : $request->user()->whatsappDevices()
                    ->orderBy('name')
                    ->get(['gowa_device_id', 'name', 'avatar_url', 'status'])
                    ->map(fn (WhatsAppDevice $device): array => [
                        'gowa_device_id' => $device->gowa_device_id,
                        'name' => $device->name,
                        'avatar_url' => S3Url::sign($device->avatar_url),
                        'is_connected' => $device->isConnected(),
                    ])
                    ->all(),
            'whatsappNotifications' => fn (): ?array => $request->user() === null
                ? null
                : app(DeviceService::class)->notificationState($request->user()),
            'flash' => [
                'status' => fn (): ?string => $request->session()->get('status'),
            ],
        ];
    }
}
