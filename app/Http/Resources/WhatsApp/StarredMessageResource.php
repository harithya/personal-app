<?php

namespace App\Http\Resources\WhatsApp;

use App\Enums\WhatsAppMessageDirection;
use App\Enums\WhatsAppMessageStatus;
use App\Models\WhatsAppChat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @property-read int $id
 * @property-read WhatsAppChat $chat
 * @property-read string|null $sender_name
 * @property-read string|null $sender_jid
 * @property-read string $type
 * @property-read string|null $body
 * @property-read string|null $media_filename
 * @property-read int|null $media_size
 * @property-read WhatsAppMessageStatus $status
 * @property-read WhatsAppMessageDirection $direction
 * @property-read Carbon $sent_at
 */
class StarredMessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'chat' => [
                'jid' => $this->chat->jid,
                'name' => $this->chat->name,
                'is_group' => (bool) $this->chat->is_group,
            ],
            'sender_name' => $this->sender_name,
            'sender_jid' => $this->sender_jid,
            'type' => $this->type,
            'body' => $this->body,
            'media_filename' => $this->media_filename,
            'media_size' => $this->media_size !== null ? (int) $this->media_size : null,
            'status' => $this->status->value,
            'is_outgoing' => $this->direction->isOutgoing(),
            'sent_at' => $this->sent_at->toIso8601String(),
        ];
    }
}
