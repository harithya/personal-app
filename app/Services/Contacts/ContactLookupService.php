<?php

namespace App\Services\Contacts;

use App\Models\Contact;
use App\Models\WhatsAppChat;
use App\Support\PhoneNormalizer;

class ContactLookupService
{
    /**
     * @var array<int, array<string, Contact>>
     */
    private array $cache = [];

    public function resolveForChat(WhatsAppChat $chat): ?Contact
    {
        if ($chat->is_group) {
            return null;
        }

        $normalized = PhoneNormalizer::fromJid($chat->jid);

        if ($normalized === null) {
            return null;
        }

        $userId = $chat->device?->user_id;

        if ($userId === null) {
            return null;
        }

        return $this->forUserId($userId)[$normalized] ?? null;
    }

    public function resolveForJid(?int $userId, ?string $jid): ?Contact
    {
        if ($userId === null || $jid === null || $jid === '') {
            return null;
        }

        $normalized = PhoneNormalizer::fromJid($jid);

        if ($normalized === null) {
            return null;
        }

        return $this->forUserId($userId)[$normalized] ?? null;
    }

    /**
     * @return array<string, Contact>
     */
    private function forUserId(int $userId): array
    {
        if (! isset($this->cache[$userId])) {
            $this->cache[$userId] = Contact::query()
                ->where('user_id', $userId)
                ->whereNotNull('phone_normalized')
                ->with(['status', 'organization'])
                ->get(['id', 'user_id', 'name', 'phone_normalized', 'avatar_url', 'email', 'notes', 'contact_status_id', 'contact_organization_id'])
                ->keyBy('phone_normalized')
                ->all();
        }

        return $this->cache[$userId];
    }
}
