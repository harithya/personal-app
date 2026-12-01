<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Resources\WhatsApp\ChatResource;
use App\Models\WhatsAppChat;
use App\Services\WhatsApp\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatBulkController extends Controller
{
    public function __construct(private readonly ChatService $chats) {}

    public function __invoke(Request $request, string $device): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:archive,unarchive,read,unread'],
            'chats' => ['required', 'array', 'min:1'],
            'chats.*' => ['string', 'max:255'],
        ]);

        $updated = [];

        foreach (array_unique($validated['chats']) as $jid) {
            $chat = $this->chats->resolveChat($request->user(), $device, $jid);

            $updated[] = match ($validated['action']) {
                'archive' => $this->chats->setArchived($chat, true),
                'unarchive' => $this->chats->setArchived($chat, false),
                'read' => $this->markRead($chat),
                'unread' => $this->chats->markUnread($chat),
            };
        }

        return response()->json([
            'chats' => ChatResource::collection($updated)->resolve(),
        ]);
    }

    private function markRead(WhatsAppChat $chat): WhatsAppChat
    {
        $this->chats->markRead($chat);

        return $chat->refresh();
    }
}
