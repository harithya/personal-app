<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Resources\WhatsApp\ChatResource;
use App\Models\User;
use App\Models\WhatsAppChat;
use App\Services\WhatsApp\ChatService;
use App\Services\WhatsApp\LabelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChatBulkController extends Controller
{
    public function __construct(
        private readonly ChatService $chats,
        private readonly LabelService $labels,
    ) {}

    public function __invoke(Request $request, string $device): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:archive,unarchive,read,unread,label'],
            'chats' => ['required', 'array', 'min:1'],
            'chats.*' => ['string', 'max:255'],
            'labels' => ['exclude_unless:action,label', 'present', 'array'],
            'labels.*' => [
                'integer',
                Rule::exists('whatsapp_labels', 'id')->where('user_id', $request->user()->id),
            ],
        ]);

        /** @var array<int, int> $labelIds */
        $labelIds = array_map('intval', $validated['labels'] ?? []);
        $updated = [];

        foreach (array_unique($validated['chats']) as $jid) {
            $chat = $this->chats->resolveChat($request->user(), $device, $jid);

            $updated[] = match ($validated['action']) {
                'archive' => $this->chats->setArchived($chat, true),
                'unarchive' => $this->chats->setArchived($chat, false),
                'read' => $this->markRead($chat),
                'unread' => $this->chats->markUnread($chat),
                'label' => $this->setLabels($request->user(), $chat, $labelIds),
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

    /**
     * Add labels while keeping the labels a chat already has. An empty list
     * removes every label from the chat.
     *
     * @param  array<int, int>  $labelIds
     */
    private function setLabels(User $user, WhatsAppChat $chat, array $labelIds): WhatsAppChat
    {
        if ($labelIds === []) {
            return $this->labels->syncForChat($user, $chat, []);
        }

        $existing = $chat->labels()
            ->pluck('whatsapp_labels.id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        return $this->labels->syncForChat($user, $chat, array_values(array_unique([...$existing, ...$labelIds])));
    }
}
