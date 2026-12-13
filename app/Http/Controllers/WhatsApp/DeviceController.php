<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Controllers\WhatsApp\Concerns\MapsGowaErrors;
use App\Http\Requests\WhatsApp\PairDeviceRequest;
use App\Http\Requests\WhatsApp\StoreDeviceRequest;
use App\Http\Requests\WhatsApp\UpdateDeviceRequest;
use App\Http\Resources\WhatsApp\DeviceResource;
use App\Models\WhatsAppDevice;
use App\Services\WhatsApp\DeviceService;
use App\Services\WhatsApp\Exceptions\GowaException;
use App\Support\S3Url;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class DeviceController extends Controller
{
    use MapsGowaErrors;

    public function __construct(private readonly DeviceService $service) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return DeviceResource::collection($this->service->devicesForIndex($request->user()));
    }

    public function store(StoreDeviceRequest $request): JsonResponse
    {
        try {
            $device = $this->service->create($request->user(), $request->string('name')->toString());
        } catch (GowaException $exception) {
            return $this->gowaError($exception);
        }

        return response()->json([
            'device' => new DeviceResource($device),
        ], 201);
    }

    public function update(UpdateDeviceRequest $request, WhatsAppDevice $device): JsonResponse
    {
        $attributes = [
            'name' => $request->string('name')->toString(),
        ];

        if ($request->exists('avatar_url')) {
            $attributes['avatar_url'] = S3Url::strip($request->input('avatar_url'));
        }

        $device = $this->service->updateProfile($device, $attributes);

        return response()->json([
            'device' => new DeviceResource($device),
        ]);
    }

    public function destroy(WhatsAppDevice $device): JsonResponse|Response
    {
        try {
            $this->service->delete($device);
        } catch (GowaException $exception) {
            return $this->gowaError($exception);
        }

        return response()->noContent();
    }

    public function logout(WhatsAppDevice $device): JsonResponse
    {
        try {
            $device = $this->service->disconnect($device);
        } catch (GowaException $exception) {
            return $this->gowaError($exception);
        }

        return response()->json([
            'device' => new DeviceResource($device),
        ]);
    }

    public function qr(WhatsAppDevice $device): JsonResponse
    {
        try {
            $payload = $this->service->startQr($device);
        } catch (GowaException $exception) {
            return $this->gowaError($exception);
        }

        return response()->json($payload);
    }

    public function pair(PairDeviceRequest $request, WhatsAppDevice $device): JsonResponse
    {
        try {
            $payload = $this->service->startPairing($device, $request->string('phone')->toString());
        } catch (GowaException $exception) {
            return $this->gowaError($exception);
        }

        return response()->json($payload);
    }

    public function status(WhatsAppDevice $device): JsonResponse
    {
        try {
            $device = $this->service->refreshStatus($device);
        } catch (GowaException $exception) {
            return $this->gowaError($exception);
        }

        return response()->json([
            'device' => new DeviceResource($device),
        ]);
    }
}
