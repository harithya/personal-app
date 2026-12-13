<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Controllers\WhatsApp\Concerns\MapsGowaErrors;
use App\Http\Requests\WhatsApp\StoreMessageRequest;
use App\Http\Resources\WhatsApp\MessageResource;
use App\Services\WhatsApp\ChatService;
use App\Services\WhatsApp\Exceptions\GowaException;
use App\Services\WhatsApp\MessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class MessageController extends Controller
{
    use MapsGowaErrors;

    public function __construct(
        private readonly ChatService $chats,
        private readonly MessageService $messages,
    ) {}

    public function store(StoreMessageRequest $request, string $device, string $chat): JsonResponse
    {
        $chatModel = $this->chats->resolveChat($request->user(), $device, $chat);
        $replyToId = trim((string) $request->input('reply_to_message_id', ''));
        $replyTo = $replyToId !== '' ? $this->messages->findByGowaId($chatModel, $replyToId) : null;

        if ($replyToId !== '' && $replyTo === null) {
            throw ValidationException::withMessages([
                'reply_to_message_id' => 'Pesan yang dibalas tidak ditemukan.',
            ]);
        }

        try {
            $file = $request->file('file');

            $mentions = array_values(array_filter(
                (array) $request->input('mentions', []),
                fn (mixed $item): bool => is_string($item) && trim($item) !== '',
            ));

            $message = $this->messages->send(
                $chatModel,
                $request->input('body'),
                $file instanceof UploadedFile ? $file : null,
                $replyTo,
                $mentions,
            );
        } catch (GowaException $exception) {
            return $this->gowaError($exception);
        }

        return response()->json([
            'message' => new MessageResource($message),
        ], 201);
    }
}
