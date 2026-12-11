<?php

namespace App\Repositories\WhatsApp;

use App\Enums\WhatsAppMessageDirection;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Repositories\WhatsApp\Concerns\ParsesGowaTimestamps;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

class ChatRepository
{
    use ParsesGowaTimestamps;

    /**
     * JIDs that represent a real conversation. WhatsApp also reports channels
     * and the status broadcast in the chat list, and those are not chats.
     *
     * @var array<int, string>
     */
    private const SUPPORTED_JID_SUFFIXES = ['@s.whatsapp.net', '@g.us', '@lid', '@c.us'];

    /**
     * @return Collection<int, WhatsAppChat>
     */
    public function forDevice(WhatsAppDevice $device): Collection
    {
        return WhatsAppChat::query()
            ->where('whatsapp_device_id', $device->id)
            ->with(['device', 'labels'])
            ->orderByRaw('pinned_at is null')
            ->orderByDesc('pinned_at')
            ->orderByRaw('last_message_at is null')
            ->orderByDesc('last_message_at')
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array<int, array{jid: string, phone: string|null, name: string|null, is_admin: bool}>  $participants
     */
    public function storeParticipants(WhatsAppChat $chat, array $participants): void
    {
        $chat->update([
            'participants' => $participants,
            'participants_synced_at' => now(),
        ]);
    }

    public function findForDevice(WhatsAppDevice $device, string $jid): ?WhatsAppChat
    {
        return WhatsAppChat::query()
            ->where('whatsapp_device_id', $device->id)
            ->where('jid', $jid)
            ->with(['device', 'labels'])
            ->first();
    }

    /**
     * Store the gateway chat list and return the chats that are new or have a
     * newer last message, so callers can pull only their messages.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return Collection<int, WhatsAppChat>
     */
    public function upsertFromGowa(WhatsAppDevice $device, array $rows): Collection
    {
        $changed = new Collection;

        $existing = WhatsAppChat::query()
            ->where('whatsapp_device_id', $device->id)
            ->get()
            ->keyBy('jid');

        foreach ($rows as $row) {
            if (! isset($row['jid'])) {
                continue;
            }

            $jid = (string) $row['jid'];

            if (! $this->isSupportedJid($jid)) {
                continue;
            }

            $lastMessageAt = $this->parseTimestamp($row['last_message_time'] ?? null);

            $attributes = [
                'name' => (string) ($row['name'] ?? $jid),
                'is_group' => str_ends_with($jid, '@g.us'),
            ];

            if ($lastMessageAt !== null) {
                $attributes['last_message_at'] = $lastMessageAt;
            }

            $chat = $existing->get($jid);

            if ($chat === null) {
                $chat = WhatsAppChat::query()->create([
                    'whatsapp_device_id' => $device->id,
                    'jid' => $jid,
                    'unread_count' => 0,
                    ...$attributes,
                ]);

                $existing->put($jid, $chat);
                $changed->push($chat);

                continue;
            }

            $previous = $chat->last_message_at;
            $advanced = $lastMessageAt !== null
                && ($previous === null || $lastMessageAt->greaterThan($previous));

            // A chat is stale when we have never pulled its messages, or when
            // the gateway reports activity newer than our last pull. Comparing
            // with messages_synced_at (not just last_message_at) keeps this
            // correct when a fast chat-list poll already advanced the timestamp
            // before the slower message backfill ran.
            $needsMessages = $chat->messages_synced_at === null
                || ($lastMessageAt !== null && $chat->messages_synced_at->lessThan($lastMessageAt));

            if ($this->hasChanges($chat, $attributes)) {
                $chat->update($attributes);
            }

            if ($needsMessages || $advanced) {
                $changed->push($chat);
            }
        }

        return $changed;
    }

    private function isSupportedJid(string $jid): bool
    {
        foreach (self::SUPPORTED_JID_SUFFIXES as $suffix) {
            if (str_ends_with($jid, $suffix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function hasChanges(WhatsAppChat $chat, array $attributes): bool
    {
        foreach ($attributes as $key => $value) {
            if ($key === 'last_message_at') {
                if ($chat->last_message_at?->getTimestamp() !== $value->getTimestamp()) {
                    return true;
                }

                continue;
            }

            if ($chat->getAttribute($key) !== $value) {
                return true;
            }
        }

        return false;
    }

    public function updatePreview(WhatsAppChat $chat, ?string $preview, ?CarbonInterface $sentAt, bool $force = false): WhatsAppChat
    {
        $existingAt = $chat->last_message_at;

        if (! $force && $sentAt !== null && $existingAt !== null && $sentAt->lessThan($existingAt)) {
            if ($chat->last_message_preview === null && $preview !== null) {
                $chat->update(['last_message_preview' => $preview]);
            }

            return $chat->refresh();
        }

        $chat->update([
            'last_message_preview' => $preview,
            'last_message_at' => $sentAt ?? $existingAt,
        ]);

        return $chat->refresh();
    }

    public function findOrCreateForJid(WhatsAppDevice $device, string $jid, string $name, bool $isGroup): WhatsAppChat
    {
        return WhatsAppChat::query()->firstOrCreate(
            [
                'whatsapp_device_id' => $device->id,
                'jid' => $jid,
            ],
            [
                'name' => $name,
                'is_group' => $isGroup,
                'unread_count' => 0,
            ],
        );
    }

    public function incrementUnread(WhatsAppChat $chat): void
    {
        $chat->increment('unread_count');
    }

    public function markMessagesSynced(WhatsAppChat $chat): void
    {
        $chat->forceFill(['messages_synced_at' => now()])->save();
    }

    public function setLastReadMessage(WhatsAppChat $chat, ?int $messageId): void
    {
        $chat->forceFill(['last_read_message_id' => $messageId])->save();
    }

    public function setArchived(WhatsAppChat $chat, bool $archived): void
    {
        $chat->forceFill(['archived_at' => $archived ? now() : null])->save();
    }

    public function setPinned(WhatsAppChat $chat, bool $pinned): void
    {
        $chat->forceFill(['pinned_at' => $pinned ? now() : null])->save();
    }

    public function markAllRead(WhatsAppDevice $device): void
    {
        WhatsAppChat::query()
            ->where('whatsapp_device_id', $device->id)
            ->where('unread_count', '>', 0)
            ->get()
            ->each(fn (WhatsAppChat $chat) => $this->markRead($chat));
    }

    /**
     * Put the badge back without losing the read state of older messages: the
     * newest incoming message stays unread, and later arrivals keep counting.
     */
    public function markUnread(WhatsAppChat $chat): void
    {
        $incoming = $chat->messages()
            ->where('direction', WhatsAppMessageDirection::Incoming->value)
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->limit(2)
            ->pluck('id');

        if ($incoming->isEmpty()) {
            return;
        }

        $chat->forceFill([
            'last_read_message_id' => $incoming->count() > 1 ? (int) $incoming[1] : null,
        ])->save();

        $this->refreshUnread($chat);
    }

    /**
     * Mark every stored message as read and clear the unread badge.
     */
    public function markRead(WhatsAppChat $chat): void
    {
        $latestId = (int) $chat->messages()
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->value('id');

        $chat->forceFill([
            'last_read_message_id' => $latestId > 0 ? $latestId : null,
            'unread_count' => 0,
        ])->save();
    }

    /**
     * Recount unread incoming messages after new messages were stored.
     */
    public function refreshUnread(WhatsAppChat $chat): void
    {
        $query = $chat->messages()
            ->where('direction', WhatsAppMessageDirection::Incoming->value);

        // Compare by (sent_at, id), not id alone: history pulled from the
        // gateway after a message was read gets higher ids even though it is
        // older, and must not come back as unread.
        $lastRead = $chat->last_read_message_id === null
            ? null
            : $chat->messages()->whereKey($chat->last_read_message_id)->first(['id', 'sent_at']);

        if ($lastRead !== null) {
            $query->where(fn ($newer) => $newer
                ->where('sent_at', '>', $lastRead->sent_at)
                ->orWhere(fn ($sameTime) => $sameTime
                    ->where('sent_at', $lastRead->sent_at)
                    ->where('id', '>', $lastRead->id)));
        } elseif ($chat->last_read_message_id !== null) {
            $query->where('id', '>', $chat->last_read_message_id);
        }

        $chat->forceFill(['unread_count' => $query->count()])->save();
    }
}
