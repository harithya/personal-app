<?php

namespace App\Services\WhatsApp;

use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Repositories\WhatsApp\ChatRepository;
use App\Repositories\WhatsApp\DeviceRepository;
use App\Services\WhatsApp\Exceptions\GowaException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ChatService
{
    public function __construct(
        private readonly GowaClient $client,
        private readonly ChatRepository $repository,
        private readonly DeviceRepository $devices,
        private readonly MessageService $messages,
    ) {}

    private const PARTICIPANTS_TTL_MINUTES = 10;

    /**
     * The chat list always comes straight from GOWA so new conversations and
     * their last activity show up without opening anything. Stored previews are
     * layered on top until messages are backfilled.
     *
     * @return array{chats: Collection<int, WhatsAppChat>, gateway_available: bool}
     */
    public function chatsForDevice(WhatsAppDevice $device, bool $withMessages = false): array
    {
        if (! $device->isConnected()) {
            return [
                'chats' => $this->repository->forDevice($device),
                'gateway_available' => true,
            ];
        }

        $available = true;

        try {
            $result = $this->client->chats($device->gowa_device_id, ['limit' => 100]);
            $rows = $result['data'] ?? [];
            $changed = $this->repository->upsertFromGowa($device, is_array($rows) ? $rows : []);

            if ($withMessages) {
                $available = $this->refreshChangedMessages($changed);
            }
        } catch (GowaException) {
            return [
                'chats' => $this->repository->forDevice($device),
                'gateway_available' => false,
            ];
        }

        return [
            'chats' => $this->repository->forDevice($device),
            'gateway_available' => $available,
        ];
    }

    /**
     * Stored chats for polling, without touching the gateway.
     *
     * @return Collection<int, WhatsAppChat>
     */
    public function storedChatsForDevice(WhatsAppDevice $device): Collection
    {
        return $this->repository->forDevice($device);
    }

    public function resolveChat(User $user, string $gowaDeviceId, string $jid): WhatsAppChat
    {
        $device = $this->devices->findForUser($user, $gowaDeviceId);

        if ($device === null) {
            throw (new ModelNotFoundException)->setModel(WhatsAppDevice::class, [$gowaDeviceId]);
        }

        $chat = $this->repository->findForDevice($device, $jid);

        if ($chat === null) {
            throw (new ModelNotFoundException)->setModel(WhatsAppChat::class, [$jid]);
        }

        return $chat;
    }

    /**
     * Group members, cached in the database so opening a group does not wait on
     * the gateway. The cache is refreshed in the background of a chat open once
     * it is older than the TTL; stale members are better than none.
     *
     * @return array<int, array{jid: string, phone: string|null, name: string|null, is_admin: bool}>
     */
    public function groupParticipants(WhatsAppChat $chat): array
    {
        if (! $chat->is_group) {
            return [];
        }

        $cached = is_array($chat->participants) ? $chat->participants : null;
        $syncedAt = $chat->participants_synced_at;

        if ($cached !== null && $syncedAt !== null && $syncedAt->gt(now()->subMinutes(self::PARTICIPANTS_TTL_MINUTES))) {
            return $cached;
        }

        $device = $chat->device;

        if ($device === null || ! $device->isConnected()) {
            return $cached ?? [];
        }

        try {
            $result = $this->client->groupParticipants($device->gowa_device_id, $chat->jid);
        } catch (GowaException) {
            return $cached ?? [];
        }

        $rows = $result['participants'] ?? [];

        if (! is_array($rows)) {
            return $cached ?? [];
        }

        $participants = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $jid = isset($row['jid']) ? (string) $row['jid'] : '';

            if ($jid === '') {
                continue;
            }

            $phone = isset($row['phone_number']) ? (string) $row['phone_number'] : '';
            $name = isset($row['display_name']) ? (string) $row['display_name'] : '';

            $participants[] = [
                'jid' => $jid,
                'phone' => $phone !== '' ? '+'.$phone : null,
                'name' => $name !== '' ? $name : null,
                'is_admin' => (bool) ($row['is_admin'] ?? false) || (bool) ($row['is_super_admin'] ?? false),
            ];
        }

        $this->repository->storeParticipants($chat, $participants);

        return $participants;
    }

    public function markRead(WhatsAppChat $chat): void
    {
        $this->repository->markRead($chat);
    }

    public function markUnread(WhatsAppChat $chat): WhatsAppChat
    {
        $this->repository->markUnread($chat);

        return $chat->refresh();
    }

    public function setArchived(WhatsAppChat $chat, bool $archived): WhatsAppChat
    {
        $this->repository->setArchived($chat, $archived);

        return $chat->refresh();
    }

    public function setPinned(WhatsAppChat $chat, bool $pinned): WhatsAppChat
    {
        $this->repository->setPinned($chat, $pinned);

        return $chat->refresh();
    }

    /**
     * @return Collection<int, WhatsAppChat>
     */
    public function markAllRead(User $user, string $gowaDeviceId): Collection
    {
        $device = $this->devices->findForUser($user, $gowaDeviceId);

        if ($device === null) {
            throw (new ModelNotFoundException)->setModel(WhatsAppDevice::class, [$gowaDeviceId]);
        }

        $this->repository->markAllRead($device);

        return $this->repository->forDevice($device);
    }

    /**
     * Pull messages only for chats whose last message advanced, so unread
     * badges stay accurate without polling every conversation.
     *
     * @param  Collection<int, WhatsAppChat>  $chats
     */
    private function refreshChangedMessages(Collection $chats): bool
    {
        $available = true;

        $targets = $chats
            ->sortByDesc(fn (WhatsAppChat $chat): int => $chat->last_message_at?->getTimestamp() ?? 0)
            ->take(5);

        foreach ($targets as $chat) {
            // One chat that fails must not fail the whole sidebar poll; the next
            // tick retries it.
            try {
                $available = $this->messages->refreshFromGowa($chat) && $available;
            } catch (GowaException) {
                $available = false;
            } catch (\Throwable $exception) {
                report($exception);
                $available = false;
            }
        }

        return $available;
    }
}
