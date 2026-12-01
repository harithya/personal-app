<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Resources\WhatsApp\StarredMessageResource;
use App\Models\WhatsAppDevice;
use App\Services\WhatsApp\DeviceService;
use App\Services\WhatsApp\MessageService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StarredMessageController extends Controller
{
    public function __construct(
        private readonly DeviceService $devices,
        private readonly MessageService $messages,
    ) {}

    public function __invoke(Request $request, string $device): JsonResponse
    {
        $deviceModel = $this->devices->findForUser($request->user(), $device);

        if ($deviceModel === null) {
            throw (new ModelNotFoundException)->setModel(WhatsAppDevice::class, [$device]);
        }

        return response()->json([
            'messages' => StarredMessageResource::collection($this->messages->starredForDevice($deviceModel))->resolve(),
        ]);
    }

    public function destroy(Request $request, string $device): JsonResponse
    {
        $deviceModel = $this->devices->findForUser($request->user(), $device);

        if ($deviceModel === null) {
            throw (new ModelNotFoundException)->setModel(WhatsAppDevice::class, [$device]);
        }

        return response()->json([
            'removed' => $this->messages->clearStarredForDevice($deviceModel),
        ]);
    }
}
