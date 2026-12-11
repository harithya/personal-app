<?php

namespace App\Repositories\WhatsApp;

use App\Enums\WhatsAppMessageDirection;
use App\Enums\WhatsAppMessageStatus;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;
use App\Repositories\WhatsApp\Concerns\ParsesGowaTimestamps;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;

class MessageRepository
{
    use ParsesGowaTimestamps;

    /**
     * @return Collection<int, WhatsAppMessage>
     */
    public function forChat(WhatsAppChat $chat): Collection
    {
        return WhatsAppMessage::query()
            ->where('whatsapp_chat_id', $chat->id)
            ->orderBy('sent_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, WhatsAppMessage>
     */
    public function recentForChat(WhatsAppChat $chat, int $limit = 50): Collection
    {
        return WhatsAppMessage::query()
            ->where('whatsapp_chat_id', $chat->id)
            // Backfilled history gets newer ids than live webhook messages, so
            // the id is not chronological; sent_at is.
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();
    }

    /**
     * Messages of the given types that carry stored media, newest first.
     *
     * @param  array<int, string>  $types
     * @return Collection<int, WhatsAppMessage>
     */
    public function sharedByTypes(WhatsAppChat $chat, array $types, int $limit = 60): Collection
    {
        return WhatsAppMessage::query()
            ->where('whatsapp_chat_id', $chat->id)
            ->whereIn('type', $types)
            ->whereNotNull('media_filename')
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function findForChat(WhatsAppChat $chat, int $messageId): ?WhatsAppMessage
    {
        return WhatsAppMessage::query()
            ->where('whatsapp_chat_id', $chat->id)
            ->whereKey($messageId)
            ->with('chat.device')
            ->first();
    }

    public function findByGowaId(WhatsAppChat $chat, string $gowaMessageId): ?WhatsAppMessage
    {
        return WhatsAppMessage::query()
            ->where('whatsapp_chat_id', $chat->id)
            ->where('gowa_message_id', $gowaMessageId)
            ->first();
    }

    public function oldestIncomingMessage(WhatsAppChat $chat): ?WhatsAppMessage
    {
        return $chat->messages()
            ->where('direction', WhatsAppMessageDirection::Incoming->value)
            ->orderBy('sent_at')
            ->orderBy('id')
            ->first(['id', 'sent_at']);
    }

    public function latestMessageBefore(WhatsAppChat $chat, WhatsAppMessage $boundary): ?WhatsAppMessage
    {
        return $chat->messages()
            ->where(fn ($query) => $query
                ->where('sent_at', '<', $boundary->sent_at)
                ->orWhere(fn ($sameTime) => $sameTime
                    ->where('sent_at', $boundary->sent_at)
                    ->where('id', '<', $boundary->id)))
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->first(['id']);
    }

    /**
     * @return Collection<int, WhatsAppMessage>
     */
    public function starredForDevice(WhatsAppDevice $device, ?int $limit = 100): Collection
    {
        $query = WhatsAppMessage::query()
            ->where('is_starred', true)
            ->whereHas('chat', fn ($query) => $query->where('whatsapp_device_id', $device->id))
            ->with('chat')
            ->orderByDesc('starred_at')
            ->orderByDesc('sent_at');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get();
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function upsertFromGowa(WhatsAppChat $chat, array $rows): void
    {
        foreach ($rows as $row) {
            if (! isset($row['id'])) {
                continue;
            }

            $gowaMessageId = (string) $row['id'];

            if ($gowaMessageId === '') {
                continue;
            }

            $isFromMe = filter_var($row['is_from_me'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $senderJid = $isFromMe ? null : $this->stringOrNull($row['sender_jid'] ?? null);
            $senderName = $isFromMe ? null : $this->stringOrNull($row['sender_display_name'] ?? null);
            $parsedSentAt = $this->parseTimestamp($row['timestamp'] ?? null);
            $type = (string) ($row['media_type'] ?? 'text');
            $type = $type !== '' ? $type : 'text';
            $body = isset($row['content']) && $row['content'] !== '' ? (string) $row['content'] : null;
            $mediaFilename = $this->filenameFrom($row['filename'] ?? null);
            $mediaSize = isset($row['file_length']) && is_numeric($row['file_length']) ? (int) $row['file_length'] : null;
            $replyToMessageId = $this->stringOrNull($row['replied_to_id'] ?? $row['reply_to_message_id'] ?? null);
            $replyToSenderJid = $this->stringOrNull($row['replied_to_sender'] ?? $row['reply_to_sender_jid'] ?? null);
            $replyToBody = $this->stringOrNull($row['quoted_body'] ?? $row['reply_to_body'] ?? null);

            $message = WhatsAppMessage::query()
                ->where('whatsapp_chat_id', $chat->id)
                ->where('gowa_message_id', $gowaMessageId)
                ->first();

            if ($message === null) {
                try {
                    WhatsAppMessage::query()->create([
                        'whatsapp_chat_id' => $chat->id,
                        'gowa_message_id' => $gowaMessageId,
                        'direction' => $isFromMe ? WhatsAppMessageDirection::Outgoing : WhatsAppMessageDirection::Incoming,
                        'sender_jid' => $senderJid,
                        'sender_name' => $senderName,
                        'type' => $type,
                        'body' => $body,
                        'reply_to_message_id' => $replyToMessageId,
                        'reply_to_sender_jid' => $replyToSenderJid,
                        'reply_to_body' => $replyToBody,
                        'media_filename' => $mediaFilename,
                        'media_size' => $mediaSize,
                        'status' => $isFromMe ? WhatsAppMessageStatus::Sent : WhatsAppMessageStatus::Delivered,
                        'sent_at' => $parsedSentAt ?? now(),
                    ]);

                    continue;
                } catch (UniqueConstraintViolationException) {
                    $message = WhatsAppMessage::query()
                        ->where('whatsapp_chat_id', $chat->id)
                        ->where('gowa_message_id', $gowaMessageId)
                        ->first();

                    if ($message === null) {
                        continue;
                    }
                }
            }

            $attributes = [
                'type' => $type,
            ];

            if ($body !== null || $message->body === null) {
                $attributes['body'] = $body;
            }

            if ($mediaFilename !== null) {
                $attributes['media_filename'] = $mediaFilename;
            }

            if ($mediaSize !== null) {
                $attributes['media_size'] = $mediaSize;
            }

            if ($parsedSentAt !== null) {
                $attributes['sent_at'] = $parsedSentAt;
            }

            // History can arrive without sender metadata for older messages;
            // keep what the webhook already stored rather than clearing it.
            if ($senderJid !== null) {
                $attributes['sender_jid'] = $senderJid;
            }

            if ($senderName !== null) {
                $attributes['sender_name'] = $senderName;
            }

            if ($replyToMessageId !== null) {
                $attributes['reply_to_message_id'] = $replyToMessageId;
            }

            if ($replyToSenderJid !== null) {
                $attributes['reply_to_sender_jid'] = $replyToSenderJid;
            }

            if ($replyToBody !== null) {
                $attributes['reply_to_body'] = $replyToBody;
            }

            $message->fill($attributes);

            if ($message->isDirty()) {
                $message->save();
            }
        }
    }

    private function stringOrNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(WhatsAppChat $chat, array $attributes): WhatsAppMessage
    {
        return $chat->messages()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(WhatsAppMessage $message, array $attributes): WhatsAppMessage
    {
        $message->update($attributes);

        return $message->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function storeFromWebhook(WhatsAppChat $chat, string $gowaMessageId, array $attributes): bool
    {
        $message = WhatsAppMessage::query()
            ->where('whatsapp_chat_id', $chat->id)
            ->where('gowa_message_id', $gowaMessageId)
            ->first();

        if ($message !== null) {
            $this->mergeWebhookUpdate($message, $attributes);

            return false;
        }

        try {
            $chat->messages()->create([
                'gowa_message_id' => $gowaMessageId,
                ...$attributes,
            ]);

            return true;
        } catch (UniqueConstraintViolationException) {
            $existing = WhatsAppMessage::query()
                ->where('whatsapp_chat_id', $chat->id)
                ->where('gowa_message_id', $gowaMessageId)
                ->first();

            if ($existing !== null) {
                $this->mergeWebhookUpdate($existing, $attributes);
            }

            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function mergeWebhookUpdate(WhatsAppMessage $message, array $attributes): void
    {
        if (array_key_exists('status', $attributes)) {
            $incomingStatus = $attributes['status'] instanceof WhatsAppMessageStatus
                ? $attributes['status']
                : WhatsAppMessageStatus::tryFrom((string) $attributes['status']);

            if ($incomingStatus === null || ! $message->status->canAdvanceTo($incomingStatus)) {
                unset($attributes['status']);
            }
        }

        foreach (['body', 'sender_jid', 'sender_name', 'reply_to_message_id', 'reply_to_sender_jid', 'reply_to_body', 'media_filename', 'media_size'] as $key) {
            if (array_key_exists($key, $attributes) && $attributes[$key] === null && $message->getAttribute($key) !== null) {
                unset($attributes[$key]);
            }
        }

        $message->fill($attributes);

        if ($message->isDirty()) {
            $message->save();
        }
    }

    /**
     * @param  array<int, string>  $ids
     */
    public function updateStatusByGowaIdsForDevice(WhatsAppDevice $device, array $ids, WhatsAppMessageStatus $status): void
    {
        $upgradableFrom = $status->upgradableFrom();

        if ($upgradableFrom === []) {
            return;
        }

        WhatsAppMessage::query()
            ->whereIn('gowa_message_id', $ids)
            ->whereIn('status', $upgradableFrom)
            ->whereHas('chat', fn ($query) => $query->where('whatsapp_device_id', $device->id))
            ->update(['status' => $status->value]);
    }

    private function filenameFrom(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $filename = basename(trim($value));

        return $filename !== '' ? $filename : null;
    }
}
