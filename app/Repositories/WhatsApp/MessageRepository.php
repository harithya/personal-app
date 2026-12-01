<?php

namespace App\Repositories\WhatsApp;

use App\Enums\WhatsAppMessageDirection;
use App\Enums\WhatsAppMessageStatus;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;
use App\Repositories\WhatsApp\Concerns\ParsesGowaTimestamps;
use Illuminate\Database\Eloquent\Collection;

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
            $sentAt = $this->parseTimestamp($row['timestamp'] ?? null) ?? now();
            $type = (string) ($row['media_type'] ?? 'text');
            $body = isset($row['content']) && $row['content'] !== '' ? (string) $row['content'] : null;
            $mediaFilename = $this->filenameFrom($row['filename'] ?? null);
            $mediaSize = isset($row['file_length']) && is_numeric($row['file_length']) ? (int) $row['file_length'] : null;

            $message = WhatsAppMessage::query()
                ->where('whatsapp_chat_id', $chat->id)
                ->where('gowa_message_id', $gowaMessageId)
                ->first();

            if ($message === null) {
                WhatsAppMessage::query()->create([
                    'whatsapp_chat_id' => $chat->id,
                    'gowa_message_id' => $gowaMessageId,
                    'direction' => $isFromMe ? WhatsAppMessageDirection::Outgoing : WhatsAppMessageDirection::Incoming,
                    'sender_jid' => $senderJid,
                    'sender_name' => $senderName,
                    'type' => $type !== '' ? $type : 'text',
                    'body' => $body,
                    'media_filename' => $mediaFilename,
                    'media_size' => $mediaSize,
                    'status' => $isFromMe ? WhatsAppMessageStatus::Sent : WhatsAppMessageStatus::Delivered,
                    'sent_at' => $sentAt,
                ]);

                continue;
            }

            $attributes = [
                'type' => $type !== '' ? $type : 'text',
                'body' => $body,
                'media_filename' => $mediaFilename,
                'media_size' => $mediaSize,
                'sent_at' => $sentAt,
            ];

            // History can arrive without sender metadata for older messages;
            // keep what the webhook already stored rather than clearing it.
            if ($senderJid !== null) {
                $attributes['sender_jid'] = $senderJid;
            }

            if ($senderName !== null) {
                $attributes['sender_name'] = $senderName;
            }

            $message->update($attributes);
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
            $message->update($attributes);

            return false;
        }

        $chat->messages()->create([
            'gowa_message_id' => $gowaMessageId,
            ...$attributes,
        ]);

        return true;
    }

    /**
     * @param  array<int, string>  $ids
     */
    public function updateStatusByGowaIdsForDevice(WhatsAppDevice $device, array $ids, WhatsAppMessageStatus $status): void
    {
        WhatsAppMessage::query()
            ->whereIn('gowa_message_id', $ids)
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
