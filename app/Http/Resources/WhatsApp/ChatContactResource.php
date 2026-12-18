<?php

namespace App\Http\Resources\WhatsApp;

use App\Http\Resources\Contacts\ContactOrganizationResource;
use App\Http\Resources\Contacts\ContactStatusResource;
use App\Models\WhatsAppChat;
use App\Services\Contacts\ContactLookupService;
use App\Support\S3Url;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property-read int $id
 * @property-read string $jid
 * @property-read string $name
 * @property-read bool $is_group
 * @property-read int $unread_count
 * @property-read Carbon|null $last_message_at
 */
class ChatContactResource extends JsonResource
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
            'is_group' => (bool) $this->is_group,
            'phone' => $this->phoneFromJid($this->jid),
            'unread_count' => (int) $this->unread_count,
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'contact' => $contact === null ? null : [
                'id' => $contact->id,
                'status' => $contact->status !== null ? (new ContactStatusResource($contact->status))->resolve() : null,
                'organization' => $contact->organization !== null ? (new ContactOrganizationResource($contact->organization))->resolve() : null,
                'email' => $contact->email,
                'notes' => $contact->notes,
                'timeline_notes' => $contact->timelineNotes()->get(['id', 'body', 'created_at'])->map(fn ($note): array => [
                    'id' => $note->id,
                    'body' => $note->body,
                    'created_at' => $note->created_at->toIso8601String(),
                ])->all(),
            ],
        ];
    }

    private function phoneFromJid(string $jid): ?string
    {
        $server = Str::after($jid, '@');

        if (! in_array($server, ['s.whatsapp.net', 'c.us'], true)) {
            return null;
        }

        $user = Str::before($jid, '@');

        return preg_match('/^\d+$/', $user) === 1 ? '+'.$user : null;
    }
}
