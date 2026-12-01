<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Controllers\WhatsApp\Concerns\MapsGowaErrors;
use App\Http\Resources\WhatsApp\MessageResource;
use App\Services\WhatsApp\ChatService;
use App\Services\WhatsApp\Exceptions\GowaException;
use App\Services\WhatsApp\MessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageStarController extends Controller
{
    use MapsGowaErrors;

    public function __construct(
        private readonly ChatService $chats,
        private readonly MessageService $messages,
    ) {}

    public function __invoke(Request $request, string $device, string $chat, int $message): JsonResponse
    {
        $validated = $request->validate([
            'starred' => ['required', 'boolean'],
        ]);

        $chatModel = $this->chats->resolveChat($request->user(), $device, $chat);
        $messageModel = $this->messages->findMessage($chatModel, $message);

        if ($messageModel === null) {
            abort(404);
        }

        try {
            $messageModel = $this->messages->setStarred($messageModel, (bool) $validated['starred']);
        } catch (GowaException $exception) {
            return $this->gowaError($exception);
        }

        return response()->json([
            'message' => (new MessageResource($messageModel))->resolve(),
        ]);
    }
}
