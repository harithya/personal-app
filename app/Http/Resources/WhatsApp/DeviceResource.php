<?php

namespace App\Http\Resources\WhatsApp;

use App\Enums\WhatsAppDeviceStatus;
use App\Support\S3Url;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @property-read int $id
 * @property-read string $gowa_device_id
 * @property-read string $name
 * @property-read string|null $avatar_url
 * @property-read string|null $phone_number
 * @property-read WhatsAppDeviceStatus $status
 * @property-read Carbon|null $last_connected_at
 */
class DeviceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'gowa_device_id' => $this->gowa_device_id,
            'name' => $this->name,
            'avatar_url' => S3Url::sign($this->avatar_url),
            'phone_number' => $this->phone_number,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'chats_count' => (int) ($this->chats_count ?? 0),
            'unread_count' => (int) ($this->chats_sum_unread_count ?? 0),
            'last_connected_at' => $this->last_connected_at?->toIso8601String(),
            'href' => route('app.whatsapp.device', $this->gowa_device_id),
        ];
    }
}
