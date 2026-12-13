<?php

namespace App\Http\Resources\WhatsApp;

use App\Enums\WhatsAppMessageDirection;
use App\Enums\WhatsAppMessageStatus;
use App\Services\Contacts\ContactLookupService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @property-read int $id
 * @property-read string|null $gowa_message_id
 * @property-read WhatsAppMessageDirection $direction
 * @property-read string|null $sender_jid
 * @property-read string|null $sender_name
 * @property-read string $type
 * @property-read string|null $body
 * @property-read string|null $reply_to_message_id
 * @property-read string|null $reply_to_sender_jid
 * @property-read string|null $reply_to_body
 * @property-read string|null $media_filename
 * @property-read int|null $media_size
 * @property-read WhatsAppMessageStatus $status
 * @property-read bool $is_starred
 * @property-read Carbon|null $starred_at
 * @property-read Carbon $sent_at
 */
class MessageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $contact = app(ContactLookupService::class)->resolveForJid($request->user()?->id, $this->sender_jid);

        return [
            'id' => $this->id,
            'gowa_message_id' => $this->gowa_message_id,
            'direction' => $this->direction->value,
            'sender_jid' => $this->sender_jid,
            'sender_name' => $contact?->name ?? $this->sender_name,
            'type' => $this->type,
            'body' => $this->body,
            'reply_to_message_id' => $this->reply_to_message_id,
            'reply_to_sender_jid' => $this->reply_to_sender_jid,
            'reply_to_body' => $this->reply_to_body,
            'media_filename' => $this->media_filename,
            'media_size' => $this->media_size !== null ? (int) $this->media_size : null,
            'status' => $this->status->value,
            'is_starred' => (bool) $this->is_starred,
            'starred_at' => $this->starred_at?->toIso8601String(),
            'sent_at' => $this->sent_at->toIso8601String(),
            'is_outgoing' => $this->direction->isOutgoing(),
        ];
    }
}
