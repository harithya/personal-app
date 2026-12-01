<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Resources\WhatsApp\ChatResource;
use App\Services\WhatsApp\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatReadAllController extends Controller
{
    public function __construct(private readonly ChatService $chats) {}

    public function __invoke(Request $request, string $device): JsonResponse
    {
        $chats = $this->chats->markAllRead($request->user(), $device);

        return response()->json([
            'chats' => ChatResource::collection($chats)->resolve(),
        ]);
    }
}
