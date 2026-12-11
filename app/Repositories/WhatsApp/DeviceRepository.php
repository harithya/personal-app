<?php

namespace App\Repositories\WhatsApp;

use App\Enums\WhatsAppMessageDirection;
use App\Models\User;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;
use Illuminate\Database\Eloquent\Collection;

class DeviceRepository
{
    /**
     * @return Collection<int, WhatsAppDevice>
     */
    public function allWithChatCounts(User $user): Collection
    {
        return WhatsAppDevice::query()
            ->where('user_id', $user->id)
            ->withCount('chats')
            ->withSum('chats', 'unread_count')
            ->orderBy('name')
            ->get();
    }

    public function findForUser(User $user, string $gowaDeviceId): ?WhatsAppDevice
    {
        return WhatsAppDevice::query()
            ->where('user_id', $user->id)
            ->where('gowa_device_id', $gowaDeviceId)
            ->first();
    }

    public function totalUnread(User $user): int
    {
        return (int) WhatsAppDevice::query()
            ->where('user_id', $user->id)
            ->join('whatsapp_chats', 'whatsapp_chats.whatsapp_device_id', '=', 'whatsapp_devices.id')
            ->whereNull('whatsapp_chats.archived_at')
            ->sum('whatsapp_chats.unread_count');
    }

    /**
     * @return array{
     *     unread_total: int,
     *     latest_unread_id: int|null,
     *     latest_unread_at: string|null,
     *     latest_incoming_id: int|null,
     *     latest_incoming_at: string|null
     * }
     */
    public function notificationState(User $user): array
    {
        $unreadTotal = $this->totalUnread($user);

        $baseIncoming = WhatsAppMessage::query()
            ->select(['whatsapp_messages.id', 'whatsapp_messages.sent_at'])
            ->join('whatsapp_chats', 'whatsapp_chats.id', '=', 'whatsapp_messages.whatsapp_chat_id')
            ->join('whatsapp_devices', 'whatsapp_devices.id', '=', 'whatsapp_chats.whatsapp_device_id')
            ->where('whatsapp_devices.user_id', $user->id)
            ->whereNull('whatsapp_chats.archived_at')
            ->where('whatsapp_messages.direction', WhatsAppMessageDirection::Incoming->value);

        $latestIncoming = (clone $baseIncoming)
            ->orderByDesc('whatsapp_messages.sent_at')
            ->orderByDesc('whatsapp_messages.id')
            ->first();

        $latestUnread = $unreadTotal > 0
            ? (clone $baseIncoming)
                ->where('whatsapp_chats.unread_count', '>', 0)
                ->orderByDesc('whatsapp_messages.sent_at')
                ->orderByDesc('whatsapp_messages.id')
                ->first()
            : null;

        return [
            'unread_total' => $unreadTotal,
            'latest_unread_id' => $latestUnread?->id,
            'latest_unread_at' => $latestUnread?->sent_at->toIso8601String(),
            'latest_incoming_id' => $latestIncoming?->id,
            'latest_incoming_at' => $latestIncoming?->sent_at->toIso8601String(),
        ];
    }

    public function findByGowaId(string $gowaDeviceId): ?WhatsAppDevice
    {
        return WhatsAppDevice::query()
            ->where('gowa_device_id', $gowaDeviceId)
            ->first();
    }

    public function findByPhoneNumber(string $phoneNumber): ?WhatsAppDevice
    {
        return WhatsAppDevice::query()
            // Paired devices store the bare number, older rows may carry a +.
            ->whereIn('phone_number', [$phoneNumber, '+'.$phoneNumber])
            ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): WhatsAppDevice
    {
        return WhatsAppDevice::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(WhatsAppDevice $device, array $attributes): WhatsAppDevice
    {
        $device->update($attributes);

        return $device->refresh();
    }

    public function delete(WhatsAppDevice $device): void
    {
        $device->delete();
    }

    /**
     * @return Collection<int, WhatsAppDevice>
     */
    public function all(): Collection
    {
        return WhatsAppDevice::query()->orderBy('name')->get();
    }
}
