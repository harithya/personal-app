<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Services\WhatsApp\ChatService;
use App\Services\WhatsApp\Exceptions\GowaException;
use App\Services\WhatsApp\MessageService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MessageMediaController extends Controller
{
    /**
     * Executable or active document types must never render inline.
     *
     * @var array<int, string>
     */
    private const UNSAFE_INLINE_TYPES = [
        'image/svg+xml',
        'text/html',
        'application/xhtml+xml',
    ];

    public function __construct(
        private readonly ChatService $chats,
        private readonly MessageService $messages,
    ) {}

    public function __invoke(Request $request, string $device, string $chat, int $message): Response
    {
        $chatModel = $this->chats->resolveChat($request->user(), $device, $chat);
        $messageModel = $this->messages->findMessage($chatModel, $message);

        abort_if($messageModel === null, 404);

        try {
            $media = $this->messages->media($messageModel);
        } catch (GowaException) {
            abort(404, 'Media tidak tersedia.');
        }

        $mimeType = strtolower(trim(explode(';', $media['content_type'])[0]));
        $inline = $media['inline'] && ! in_array($mimeType, self::UNSAFE_INLINE_TYPES, true);

        return response($media['content'])
            ->header('Content-Type', $media['content_type'])
            ->header(
                'Content-Disposition',
                ($inline ? 'inline' : 'attachment').'; filename="'.$media['filename'].'"',
            )
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Cache-Control', 'private, max-age=86400');
    }
}
