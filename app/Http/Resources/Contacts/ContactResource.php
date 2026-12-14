<?php

namespace App\Http\Resources\Contacts;

use App\Models\ContactOrganization;
use App\Models\ContactStatus;
use App\Support\S3Url;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @property-read int $id
 * @property-read int|null $contact_status_id
 * @property-read int|null $contact_organization_id
 * @property-read string $name
 * @property-read string|null $phone
 * @property-read string|null $phone_normalized
 * @property-read string|null $email
 * @property-read string|null $avatar_url
 * @property-read string|null $notes
 * @property-read ContactStatus|null $status
 * @property-read ContactOrganization|null $organization
 */
class ContactResource extends JsonResource
{
    /**
     * @param  array<string, array{chat_url: string, last_contact_at: Carbon|null}>  $chatLinks
     */
    public function __construct(
        mixed $resource,
        private readonly array $chatLinks = [],
        private readonly ?string $avatarDeviceId = null,
    ) {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $link = $this->phone_normalized !== null ? ($this->chatLinks[$this->phone_normalized] ?? null) : null;
        $rawAvatarUrl = $this->avatar_url;
        if ($rawAvatarUrl !== null && str_starts_with(ltrim($rawAvatarUrl, '/'), 'app/whatsapp/') && ! str_contains($rawAvatarUrl, 'jid=')) {
            $rawAvatarUrl = null;
        }
        $avatarUrl = S3Url::sign($rawAvatarUrl);

        if ($avatarUrl === null && $this->avatarDeviceId !== null && $this->phone_normalized !== null) {
            $avatarUrl = route('app.whatsapp.avatar', [
                'device' => $this->avatarDeviceId,
                'jid' => $this->phone_normalized.'@s.whatsapp.net',
            ]);
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'phone_normalized' => $this->phone_normalized,
            'email' => $this->email,
            'avatar_url' => $avatarUrl,
            'notes' => $this->notes,
            'timeline_notes' => $this->resource->timelineNotes()->get(['id', 'body', 'created_at'])->map(fn ($note): array => [
                'id' => $note->id,
                'body' => $note->body,
                'created_at' => $note->created_at->toIso8601String(),
            ])->all(),
            'contact_status_id' => $this->contact_status_id,
            'status' => $this->status !== null ? (new ContactStatusResource($this->status))->resolve() : null,
            'contact_organization_id' => $this->contact_organization_id,
            'organization' => $this->organization !== null ? (new ContactOrganizationResource($this->organization))->resolve() : null,
            'chat_url' => $link['chat_url'] ?? null,
            'last_contact_at' => ($link['last_contact_at'] ?? null)?->toIso8601String(),
        ];
    }
}
