<?php

namespace App\Services\WhatsApp;

use App\Enums\WhatsAppMessageDirection;
use App\Enums\WhatsAppMessageStatus;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;
use App\Repositories\WhatsApp\ChatRepository;
use App\Repositories\WhatsApp\MessageRepository;
use App\Services\WhatsApp\Exceptions\GowaException;
use App\Services\WhatsApp\Exceptions\GowaRequestException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class MessageService
{
    public function __construct(
        private readonly GowaClient $client,
        private readonly MessageRepository $messages,
        private readonly ChatRepository $chats,
    ) {}

    /**
     * @return array{messages: Collection<int, WhatsAppMessage>, gateway_available: bool}
     */
    public function messagesForChat(WhatsAppChat $chat): array
    {
        // Switching chats reads from the database. The gateway is only asked
        // when the stored history is behind what the chat list already knows
        // about, so opening a conversation never shows stale messages.
        $available = $this->isStale($chat)
            ? $this->refreshFromGowa($chat)
            : (bool) $chat->device?->isConnected();

        return [
            'messages' => $this->messages->forChat($chat),
            'gateway_available' => $available,
        ];
    }

    /**
     * Refresh a conversation only when its stored history is behind the last
     * activity reported by the gateway chat list. The throttle keeps repeated
     * polls from hammering the gateway.
     */
    public function refreshIfStale(WhatsAppChat $chat, int $throttleSeconds = 8): ?bool
    {
        if (! $this->isStale($chat, true)) {
            return null;
        }

        if (! Cache::add('whatsapp:stale-refresh:'.$chat->id, true, $throttleSeconds)) {
            return null;
        }

        return $this->refreshFromGowa($chat);
    }

    /**
     * The chat list poll keeps last_message_at fresh from the gateway, while
     * messages_synced_at tells when we last pulled the conversation itself.
     */
    private function isStale(WhatsAppChat $chat, bool $includeSameSecond = false): bool
    {
        if ($chat->messages_synced_at === null) {
            return true;
        }

        if ($chat->last_message_at === null) {
            return false;
        }

        return $includeSameSecond
            ? $chat->messages_synced_at->lessThanOrEqualTo($chat->last_message_at)
            : $chat->messages_synced_at->lessThan($chat->last_message_at);
    }

    /**
     * Pull the latest history from GOWA and store it. Returns false when the
     * gateway is unreachable so callers can fall back to stored messages.
     */
    public function refreshFromGowa(WhatsAppChat $chat): bool
    {
        $device = $chat->device;

        if ($device === null || ! $device->isConnected()) {
            return true;
        }

        $isFirstSync = $chat->messages_synced_at === null;
        $earliestUnread = ($isFirstSync && $chat->unread_count > 0 && $chat->last_read_message_id === null)
            ? $this->messages->oldestIncomingMessage($chat)
            : null;

        try {
            $result = $this->client->messages($device->gowa_device_id, $chat->jid, ['limit' => 100]);
            $rows = $result['data'] ?? [];
            $this->messages->upsertFromGowa($chat, is_array($rows) ? $rows : []);
            $this->refreshPreview($chat);

            $this->chats->markMessagesSynced($chat);

            if ($isFirstSync && $earliestUnread === null) {
                // Imported history is not unread; only later arrivals count.
                $this->chats->markRead($chat);
            } else {
                if ($earliestUnread !== null) {
                    $beforeUnread = $this->messages->latestMessageBefore($chat, $earliestUnread);
                    $this->chats->setLastReadMessage($chat, $beforeUnread?->id);
                }

                $this->chats->refreshUnread($chat);
            }

            return true;
        } catch (GowaException) {
            return false;
        }
    }

    /**
     * @param  array<int, string>  $mentions
     */
    public function send(WhatsAppChat $chat, ?string $body = null, ?UploadedFile $file = null, ?WhatsAppMessage $replyTo = null, array $mentions = []): WhatsAppMessage
    {
        $device = $chat->device;
        $body = trim((string) $body);
        $body = $body !== '' ? $body : null;

        if ($device === null || ! $device->isConnected()) {
            throw new GowaRequestException('DEVICE_NOT_CONNECTED', 'Perangkat belum terhubung ke WhatsApp.', 422);
        }

        if ($body === null && $file === null) {
            throw new GowaRequestException('EMPTY_MESSAGE', 'Pesan tidak boleh kosong.', 422);
        }

        $type = $file === null ? 'text' : $this->mediaType($file);
        $replyMessageId = $replyTo?->gowa_message_id;

        $message = $this->messages->create($chat, [
            'direction' => WhatsAppMessageDirection::Outgoing,
            'type' => $type,
            'body' => $body,
            'media_filename' => $file?->getClientOriginalName(),
            'media_size' => $file?->getSize(),
            'status' => WhatsAppMessageStatus::Pending,
            'sent_at' => now(),
            ...$this->replyAttributes($replyTo),
        ]);

        try {
            $result = $file === null
                ? $this->client->sendMessage($device->gowa_device_id, $chat->jid, (string) $body, $replyMessageId, $mentions)
                : $this->sendAttachment($device->gowa_device_id, $chat, $type, $body, $file, $replyMessageId);

            $message = $this->messages->update($message, [
                'gowa_message_id' => $result['message_id'] ?? null,
                'status' => WhatsAppMessageStatus::Sent,
                'sent_at' => now(),
            ]);
        } catch (GowaException $exception) {
            $this->messages->update($message, ['status' => WhatsAppMessageStatus::Failed]);

            throw $exception;
        }

        $this->chats->updatePreview(
            $chat,
            $this->previewText($body, $type, $message->media_filename),
            $message->sent_at,
        );

        return $message;
    }

    /**
     * @return array<string, mixed>
     */
    private function replyAttributes(?WhatsAppMessage $replyTo): array
    {
        if ($replyTo === null || $replyTo->gowa_message_id === null) {
            return [];
        }

        return [
            'reply_to_message_id' => $replyTo->gowa_message_id,
            'reply_to_sender_jid' => $replyTo->isOutgoing() ? null : $replyTo->sender_jid,
            'reply_to_body' => $this->previewText($replyTo->body, $replyTo->type, $replyTo->media_filename),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sendAttachment(
        string $deviceId,
        WhatsAppChat $chat,
        string $type,
        ?string $body,
        UploadedFile $file,
        ?string $replyMessageId = null,
    ): array {
        $contents = (string) file_get_contents($file->getRealPath());
        $filename = $file->getClientOriginalName();

        return $type === 'image'
            ? $this->client->sendImage($deviceId, $chat->jid, $contents, $filename, $body, $replyMessageId)
            : $this->client->sendFile($deviceId, $chat->jid, $contents, $filename, $body, $replyMessageId);
    }

    private function mediaType(UploadedFile $file): string
    {
        return str_starts_with((string) $file->getMimeType(), 'image/') ? 'image' : 'document';
    }

    private function refreshPreview(WhatsAppChat $chat): void
    {
        $latest = $this->messages->recentForChat($chat, 1)->last();

        if ($latest === null) {
            return;
        }

        $this->chats->updatePreview(
            $chat,
            $this->previewText($latest->body, $latest->type, $latest->media_filename),
            $latest->sent_at,
            force: true,
        );
    }

    public static function formatPreview(?string $body, string $type, ?string $filename = null): string
    {
        $trimmed = trim((string) $body);

        if ($trimmed !== '') {
            return Str::limit($trimmed, 120);
        }

        return match ($type) {
            'image' => 'Gambar',
            'sticker' => 'Stiker',
            'video', 'video_note' => 'Video',
            'audio', 'ptt' => 'Pesan suara',
            'document' => $filename ?? 'Dokumen',
            default => '['.$type.']',
        };
    }

    private function previewText(?string $body, string $type, ?string $filename = null): string
    {
        return self::formatPreview($body, $type, $filename);
    }

    /**
     * @return Collection<int, WhatsAppMessage>
     */
    public function recentMessages(WhatsAppChat $chat, int $limit = 50): Collection
    {
        return $this->messages->recentForChat($chat, $limit);
    }

    public function findMessage(WhatsAppChat $chat, int $messageId): ?WhatsAppMessage
    {
        return $this->messages->findForChat($chat, $messageId);
    }

    public function findByGowaId(WhatsAppChat $chat, string $gowaMessageId): ?WhatsAppMessage
    {
        return $this->messages->findByGowaId($chat, $gowaMessageId);
    }

    public function setStarred(WhatsAppMessage $message, bool $starred): WhatsAppMessage
    {
        $chat = $message->chat;
        $device = $chat?->device;
        $gowaMessageId = $message->gowa_message_id;

        if ($chat === null || $device === null || ! $device->isConnected()) {
            throw new GowaRequestException('DEVICE_NOT_CONNECTED', 'Perangkat belum terhubung ke WhatsApp.', 422);
        }

        if ($gowaMessageId === null) {
            throw new GowaRequestException('MESSAGE_NOT_SYNCED', 'Pesan ini belum tersinkron ke GOWA.', 422);
        }

        $this->client->setMessageStarred($device->gowa_device_id, $chat->jid, $gowaMessageId, $starred);

        return $this->messages->update($message, [
            'is_starred' => $starred,
            'starred_at' => $starred ? now() : null,
        ]);
    }

    /**
     * @return Collection<int, WhatsAppMessage>
     */
    public function starredForDevice(WhatsAppDevice $device): Collection
    {
        return $this->messages->starredForDevice($device);
    }

    /**
     * Remove the star from every stored starred message of a device. The
     * gateway is updated best effort so an offline device still clears locally.
     */
    public function clearStarredForDevice(WhatsAppDevice $device): int
    {
        $messages = $this->messages->starredForDevice($device, null);
        $connected = $device->isConnected();

        foreach ($messages as $message) {
            $chat = $message->chat;

            if ($connected && $chat !== null && $message->gowa_message_id !== null) {
                try {
                    $this->client->setMessageStarred($device->gowa_device_id, $chat->jid, $message->gowa_message_id, false);
                } catch (GowaException) {
                    // Keep clearing local state even when the gateway rejects the call.
                }
            }

            $this->messages->update($message, [
                'is_starred' => false,
                'starred_at' => null,
            ]);
        }

        return $messages->count();
    }

    /**
     * Media and documents that were shared in a conversation, newest first.
     *
     * @return array{media: Collection<int, WhatsAppMessage>, documents: Collection<int, WhatsAppMessage>}
     */
    public function sharedMedia(WhatsAppChat $chat): array
    {
        return [
            'media' => $this->messages->sharedByTypes($chat, ['image', 'video', 'video_note']),
            'documents' => $this->messages->sharedByTypes($chat, ['document']),
        ];
    }

    /**
     * Download the media of a message through GOWA.
     *
     * @return array{content: string, content_type: string, filename: string, inline: bool}
     */
    public function media(WhatsAppMessage $message): array
    {
        $chat = $message->chat;
        $device = $chat?->device;
        $gowaMessageId = $message->gowa_message_id;

        if ($chat === null || $device === null || $gowaMessageId === null || ! $device->isConnected()) {
            throw new GowaRequestException('MEDIA_UNAVAILABLE', 'Media tidak tersedia untuk pesan ini.', 404);
        }

        $media = $this->client->downloadMedia($device->gowa_device_id, $chat->jid, $gowaMessageId);
        $asset = $this->client->download($media['file_url']);

        return [
            'content' => $asset['content'],
            'content_type' => $asset['content_type'],
            'filename' => $this->safeFilename(
                $media['filename'] ?? $message->media_filename ?? $media['media_type'] ?? 'media',
            ),
            'inline' => in_array($message->type, ['image', 'sticker', 'video', 'video_note', 'audio', 'ptt'], true),
        ];
    }

    private function safeFilename(string $filename): string
    {
        $clean = str_replace(['"', "\r", "\n"], '', basename($filename));

        return $clean !== '' ? $clean : 'media';
    }
}
