<?php

namespace App\Http\Resources\WhatsApp;

use App\Services\Contacts\ContactLookupService;
use App\Support\S3Url;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read array{jid: string, phone: string|null, name: string|null, is_admin: bool} $resource
 */
class GroupParticipantResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $contact = app(ContactLookupService::class)->resolveForJid($request->user()?->id, $this->resource['jid']);
        $avatarUrl = $contact?->avatar_url !== null ? S3Url::sign($contact->avatar_url) : null;
        $device = $request->route('device');

        if ($avatarUrl === null && is_string($device) && $device !== '' && $this->resource['jid'] !== '') {
            $avatarUrl = route('app.whatsapp.avatar', [
                'device' => $device,
                'jid' => $this->resource['jid'],
            ]);
        }

        return [
            'jid' => $this->resource['jid'],
            'phone' => $this->resource['phone'],
            'name' => $contact?->name ?? $this->resource['name'],
            'avatar_url' => $avatarUrl,
            'is_admin' => $this->resource['is_admin'],
        ];
    }
}
