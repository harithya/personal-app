<?php

namespace App\Http\Resources\WhatsApp;

use App\Http\Resources\Contacts\ContactStatusResource;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppLabel;
use App\Services\Contacts\ContactLookupService;
use App\Support\S3Url;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @property-read int $id
 * @property-read string $jid
 * @property-read string $name
 * @property-read bool $is_group
 * @property-read int $unread_count
 * @property-read string|null $last_message_preview
 * @property-read Carbon|null $last_message_at
 * @property-read Carbon|null $archived_at
 * @property-read Carbon|null $pinned_at
 * @property-read Collection<int, WhatsAppLabel> $labels
 */
class ChatResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $contact = $this->resource instanceof WhatsAppChat
            ? app(ContactLookupService::class)->resolveForChat($this->resource)
            : null;

        $rawAvatarUrl = $contact?->avatar_url;
        if ($rawAvatarUrl !== null && str_starts_with(ltrim($rawAvatarUrl, '/'), 'app/whatsapp/') && ! str_contains($rawAvatarUrl, 'jid=')) {
            $rawAvatarUrl = null;
        }

        return [
            'id' => $this->id,
            'jid' => $this->jid,
            'name' => $contact?->name ?? $this->name,
            'avatar_url' => $rawAvatarUrl !== null ? S3Url::sign($rawAvatarUrl) : null,
            'contact_status' => $contact?->status !== null ? (new ContactStatusResource($contact->status))->resolve() : null,
            'is_group' => (bool) $this->is_group,
            'unread_count' => (int) $this->unread_count,
            'last_message_preview' => $this->last_message_preview,
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'is_archived' => $this->archived_at !== null,
            'archived_at' => $this->archived_at?->toIso8601String(),
            'is_pinned' => $this->pinned_at !== null,
            'pinned_at' => $this->pinned_at?->toIso8601String(),
            'labels' => LabelResource::collection($this->labels)->resolve(),
        ];
    }
}
