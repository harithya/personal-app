<?php

namespace App\Repositories\WhatsApp;

use App\Models\User;
use App\Models\WhatsAppDevice;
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
