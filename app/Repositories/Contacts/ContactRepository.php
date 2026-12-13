<?php

namespace App\Repositories\Contacts;

use App\Models\Contact;
use App\Models\ContactOrganization;
use App\Models\ContactStatus;
use App\Models\User;
use App\Models\WhatsAppChat;
use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class ContactRepository
{
    /**
     * @return Collection<int, Contact>
     */
    public function forUser(User $user): Collection
    {
        return Contact::query()
            ->where('user_id', $user->id)
            ->with(['status', 'organization'])
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, ContactStatus>
     */
    public function statusesForUser(User $user): Collection
    {
        return ContactStatus::query()
            ->where('user_id', $user->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, ContactOrganization>
     */
    public function organizationsForUser(User $user): Collection
    {
        return ContactOrganization::query()
            ->where('user_id', $user->id)
            ->orderBy('name')
            ->get();
    }

    /**
     * Map normalized phone numbers to their latest WhatsApp chat URL and timestamp.
     *
     * @return array<string, array{chat_url: string, last_contact_at: Carbon|null}>
     */
    public function chatLinksForUser(User $user): array
    {
        $chats = WhatsAppChat::query()
            ->whereHas('device', fn ($query) => $query->where('user_id', $user->id))
            ->where('is_group', false)
            ->with('device:id,gowa_device_id')
            ->orderByDesc('last_message_at')
            ->get(['id', 'whatsapp_device_id', 'jid', 'last_message_at']);

        $links = [];

        foreach ($chats as $chat) {
            $normalized = PhoneNormalizer::fromJid($chat->jid);

            if ($normalized === null || isset($links[$normalized]) || $chat->device === null) {
                continue;
            }

            $links[$normalized] = [
                'chat_url' => route('app.whatsapp.chat', [
                    'device' => $chat->device->gowa_device_id,
                    'chat' => $chat->jid,
                ]),
                'last_contact_at' => $chat->last_message_at,
            ];
        }

        return $links;
    }

    /**
     * @return array<string, Contact>
     */
    public function lookupByPhoneForUser(User $user): array
    {
        return Contact::query()
            ->where('user_id', $user->id)
            ->whereNotNull('phone_normalized')
            ->get(['id', 'name', 'phone_normalized', 'avatar_url'])
            ->keyBy('phone_normalized')
            ->all();
    }
}
