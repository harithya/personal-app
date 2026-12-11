<?php

namespace App\Services\WhatsApp;

use App\Enums\WhatsAppDeviceStatus;
use App\Enums\WhatsAppMessageDirection;
use App\Enums\WhatsAppMessageStatus;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppWebhookEvent;
use App\Repositories\WhatsApp\ChatRepository;
use App\Repositories\WhatsApp\DeviceRepository;
use App\Repositories\WhatsApp\MessageRepository;
use App\Repositories\WhatsApp\WebhookEventRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class WebhookService
{
    public function __construct(
        private readonly WebhookEventRepository $events,
        private readonly DeviceRepository $devices,
        private readonly ChatRepository $chats,
        private readonly MessageRepository $messages,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{event: WhatsAppWebhookEvent, duplicate: bool}
     */
    public function record(array $payload): array
    {
        $event = (string) ($payload['event'] ?? '');
        $deviceId = $this->deviceIdentifier($payload);
        $body = $payload['payload'] ?? [];
        // The top-level timestamp keeps repeat device events (a second logout
        // with the same reason) apart, while GOWA retries resend it unchanged.
        $dedupeKey = hash('sha256', implode('|', [
            $deviceId ?? '',
            $event,
            (string) ($payload['timestamp'] ?? ''),
            (string) json_encode(is_array($body) ? $body : [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ]));

        [$record, $created] = $this->events->record($dedupeKey, $deviceId, $event, $payload);

        return ['event' => $record, 'duplicate' => ! $created];
    }

    public function process(WhatsAppWebhookEvent $event): void
    {
        if ($event->isProcessed()) {
            return;
        }

        $device = $this->resolveDevice($event->gowa_device_id);

        if ($device !== null) {
            if ($event->event === 'message') {
                $this->processMessage($device, $event);
            } elseif ($event->event === 'message.ack') {
                $this->processAck($device, $event);
            } elseif (in_array($event->event, ['device.logged_out', 'device.temporary_ban'], true)) {
                // Unlinked from the phone or banned by WhatsApp: stop showing
                // the number as connected so sending is blocked and the user
                // sees it needs attention. Re-pairing sets it connected again.
                $this->devices->update($device, ['status' => WhatsAppDeviceStatus::Disconnected]);
            }
        }

        $this->events->markProcessed($event);
    }

    /**
     * GOWA puts the account JID (628...@s.whatsapp.net) in device_id and the
     * slot registered through POST /devices, which is our gowa_device_id, in
     * session_id. Prefer the slot; keep device_id for older GOWA versions.
     *
     * @param  array<string, mixed>  $payload
     */
    private function deviceIdentifier(array $payload): ?string
    {
        foreach (['session_id', 'device_id'] as $key) {
            $value = trim((string) ($payload[$key] ?? ''));

            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    private function resolveDevice(?string $identifier): ?WhatsAppDevice
    {
        if ($identifier === null) {
            return null;
        }

        $device = $this->devices->findByGowaId($identifier);

        if ($device !== null || ! str_contains($identifier, '@')) {
            return $device;
        }

        // Only an account JID was sent: match it to the paired phone number.
        $phone = Str::before(Str::before($identifier, '@'), ':');

        return $phone === '' ? null : $this->devices->findByPhoneNumber($phone);
    }

    private function processMessage(WhatsAppDevice $device, WhatsAppWebhookEvent $event): void
    {
        $payload = $this->payload($event);
        $chatJid = (string) ($payload['chat_id'] ?? '');
        $gowaMessageId = (string) ($payload['id'] ?? '');

        if ($chatJid === '' || $gowaMessageId === '') {
            return;
        }

        $isFromMe = filter_var($payload['is_from_me'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $body = isset($payload['body']) && $payload['body'] !== '' ? (string) $payload['body'] : null;
        $type = $this->messageType($payload);
        $mediaFilename = $this->mediaFilename($payload, $type);
        $sentAt = $this->parseTimestamp($payload['timestamp'] ?? null) ?? now();
        $isGroup = str_ends_with($chatJid, '@g.us');
        $showSender = $isGroup && ! $isFromMe;
        $replyToId = trim((string) ($payload['replied_to_id'] ?? ''));
        $replyToSender = trim((string) ($payload['replied_to_sender'] ?? ''));
        $quotedBody = isset($payload['quoted_body']) && $payload['quoted_body'] !== ''
            ? (string) $payload['quoted_body']
            : null;

        $chat = $this->chats->findOrCreateForJid(
            $device,
            $chatJid,
            $this->chatName($payload, $chatJid),
            $isGroup,
        );

        $created = $this->messages->storeFromWebhook($chat, $gowaMessageId, [
            'direction' => $isFromMe ? WhatsAppMessageDirection::Outgoing : WhatsAppMessageDirection::Incoming,
            'sender_jid' => $showSender ? $this->senderJid($payload) : null,
            'sender_name' => $showSender ? $this->senderName($payload) : null,
            'type' => $type,
            'body' => $body,
            'reply_to_message_id' => $replyToId !== '' ? $replyToId : null,
            'reply_to_sender_jid' => $replyToSender !== '' ? $replyToSender : null,
            'reply_to_body' => $quotedBody,
            'media_filename' => $mediaFilename,
            'status' => $isFromMe ? WhatsAppMessageStatus::Sent : WhatsAppMessageStatus::Delivered,
            'sent_at' => $sentAt,
        ]);

        if (! $created) {
            return;
        }

        if (! $isFromMe) {
            $this->chats->incrementUnread($chat);
        } else {
            $this->chats->markRead($chat);
        }

        $this->chats->updatePreview(
            $chat,
            MessageService::formatPreview($body, $type, $mediaFilename),
            $sentAt,
        );
    }

    private function processAck(WhatsAppDevice $device, WhatsAppWebhookEvent $event): void
    {
        $payload = $this->payload($event);
        $ids = $payload['ids'] ?? [];

        if (is_string($ids)) {
            $ids = [$ids];
        }

        if (! is_array($ids) || $ids === []) {
            return;
        }

        $status = match (mb_strtolower((string) ($payload['receipt_type'] ?? ''))) {
            'read', 'played' => WhatsAppMessageStatus::Read,
            'delivered' => WhatsAppMessageStatus::Delivered,
            'sent', 'server_ack' => WhatsAppMessageStatus::Sent,
            default => null,
        };

        if ($status === null) {
            return;
        }

        $this->messages->updateStatusByGowaIdsForDevice(
            $device,
            array_values(array_map('strval', $ids)),
            $status,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(WhatsAppWebhookEvent $event): array
    {
        $payload = $event->payload['payload'] ?? [];

        return is_array($payload) ? $payload : [];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function chatName(array $payload, string $chatJid): string
    {
        $name = trim((string) ($payload['from_name'] ?? ''));

        if ($name !== '') {
            return $name;
        }

        return Str::before($chatJid, '@');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function senderJid(array $payload): ?string
    {
        $jid = trim((string) ($payload['from'] ?? $payload['participant'] ?? ''));

        return $jid !== '' ? $jid : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function senderName(array $payload): ?string
    {
        foreach (['sender_display_name', 'from_name'] as $key) {
            $name = trim((string) ($payload[$key] ?? ''));

            if ($name !== '') {
                return $name;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function messageType(array $payload): string
    {
        foreach (['image', 'video', 'audio', 'document', 'sticker'] as $type) {
            if (array_key_exists($type, $payload)) {
                return $type;
            }
        }

        return 'text';
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function mediaFilename(array $payload, string $type): ?string
    {
        $field = $payload[$type] ?? null;
        $candidate = match (true) {
            is_array($field) => $field['filename'] ?? $field['path'] ?? $field['url'] ?? null,
            is_string($field) => $field,
            default => null,
        };

        if (! is_string($candidate)) {
            return null;
        }

        $filename = basename(trim($candidate));

        return $filename !== '' ? $filename : null;
    }

    private function parseTimestamp(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            // GOWA sends offsets (usually +07:00); store everything in UTC so
            // comparisons with now() and the UI stay correct.
            return Carbon::parse($value)->utc();
        } catch (\Throwable) {
            return null;
        }
    }
}
