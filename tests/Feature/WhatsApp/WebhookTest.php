<?php

use App\Enums\WhatsAppDeviceStatus;
use App\Enums\WhatsAppMessageStatus;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppWebhookEvent;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    config(['whatsapp.webhook_secret' => 'secret']);
});

function postSignedWebhook($test, array $payload, ?string $secret = 'secret'): TestResponse
{
    $body = json_encode($payload, JSON_THROW_ON_ERROR);
    $server = [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
    ];

    if ($secret !== null) {
        $server['HTTP_X-Hub-Signature-256'] = 'sha256='.hash_hmac('sha256', $body, $secret);
    }

    return $test->call('POST', route('webhooks.gowa'), [], [], [], $server, $body);
}

function messageWebhookPayload(WhatsAppDevice $device, array $overrides = []): array
{
    return [
        'event' => 'message',
        // Real GOWA shape: device_id is the account JID, session_id is the slot.
        'device_id' => '6281111111111@s.whatsapp.net',
        'session_id' => $device->gowa_device_id,
        'payload' => [
            'id' => 'WA-MESSAGE-1',
            'chat_id' => '628123456789@s.whatsapp.net',
            'from' => '628123456789@s.whatsapp.net',
            'from_name' => 'Dewi Lestari',
            'body' => 'Halo dari webhook',
            'is_from_me' => false,
            'timestamp' => '2026-11-29T05:00:00Z',
            ...$overrides,
        ],
    ];
}

test('stores and processes an incoming message webhook', function () {
    $device = WhatsAppDevice::factory()->create();

    postSignedWebhook($this, messageWebhookPayload($device))
        ->assertStatus(202)
        ->assertJsonPath('status', 'accepted');

    $event = WhatsAppWebhookEvent::sole();

    expect($event->processed_at)->not->toBeNull()
        ->and($event->event)->toBe('message');

    $chat = WhatsAppChat::sole();

    expect($chat->jid)->toBe('628123456789@s.whatsapp.net')
        ->and($chat->name)->toBe('Dewi Lestari')
        ->and($chat->is_group)->toBeFalse()
        ->and($chat->unread_count)->toBe(1)
        ->and($chat->last_message_preview)->toBe('Halo dari webhook');

    $message = WhatsAppMessage::sole();

    expect($message->gowa_message_id)->toBe('WA-MESSAGE-1')
        ->and($message->body)->toBe('Halo dari webhook')
        ->and($message->isOutgoing())->toBeFalse()
        ->and($message->sender_jid)->toBeNull()
        ->and($message->sender_name)->toBeNull()
        ->and($message->status)->toBe(WhatsAppMessageStatus::Delivered);
});

test('keeps group chats marked as groups', function () {
    $device = WhatsAppDevice::factory()->create();

    postSignedWebhook($this, messageWebhookPayload($device, [
        'id' => 'WA-GROUP-1',
        'chat_id' => '120363000000000001@g.us',
        'from' => '628111111111@s.whatsapp.net',
        'from_name' => 'Rizky',
        'body' => 'Halo tim',
    ]))->assertStatus(202);

    $chat = WhatsAppChat::sole();

    expect($chat->is_group)->toBeTrue()
        ->and($chat->name)->toBe('Rizky')
        ->and($chat->unread_count)->toBe(1);

    $message = WhatsAppMessage::sole();

    expect($message->sender_jid)->toBe('628111111111@s.whatsapp.net')
        ->and($message->sender_name)->toBe('Rizky');
});

test('stores reply metadata from a quoted webhook message', function () {
    $device = WhatsAppDevice::factory()->create();

    postSignedWebhook($this, messageWebhookPayload($device, [
        'id' => 'WA-REPLY-1',
        'body' => 'Betul kak',
        'replied_to_id' => 'WA-ORIGINAL-1',
        'replied_to_sender' => '628999999999@s.whatsapp.net',
        'quoted_body' => 'Jadwal kelas minggu depan?',
    ]))->assertStatus(202);

    $message = WhatsAppMessage::sole();

    expect($message->reply_to_message_id)->toBe('WA-ORIGINAL-1')
        ->and($message->reply_to_sender_jid)->toBe('628999999999@s.whatsapp.net')
        ->and($message->reply_to_body)->toBe('Jadwal kelas minggu depan?');
});

test('ignores duplicate webhook deliveries', function () {
    $device = WhatsAppDevice::factory()->create();
    $payload = messageWebhookPayload($device);

    postSignedWebhook($this, $payload)->assertStatus(202);
    postSignedWebhook($this, $payload)
        ->assertOk()
        ->assertJsonPath('status', 'duplicate');

    expect(WhatsAppWebhookEvent::count())->toBe(1)
        ->and(WhatsAppMessage::count())->toBe(1)
        ->and(WhatsAppChat::sole()->unread_count)->toBe(1);
});

test('updates message status from an ack webhook', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
    ]);
    $message = WhatsAppMessage::factory()->for($chat, 'chat')->outgoing()->create([
        'gowa_message_id' => 'WA-OUT-1',
    ]);

    postSignedWebhook($this, [
        'event' => 'message.ack',
        'device_id' => '6281111111111@s.whatsapp.net',
        'session_id' => $device->gowa_device_id,
        'payload' => [
            'receipt_type' => 'read',
            'ids' => ['WA-OUT-1'],
            'chat_id' => $chat->jid,
        ],
    ])->assertStatus(202);

    expect($message->refresh()->status)->toBe(WhatsAppMessageStatus::Read);
});

test('matches the device by its paired number when gowa sends no session id', function () {
    $device = WhatsAppDevice::factory()->create(['phone_number' => '6281234500000']);

    postSignedWebhook($this, [
        'event' => 'message',
        'device_id' => '6281234500000@s.whatsapp.net',
        'payload' => [
            'id' => 'WA-LEGACY-1',
            'chat_id' => '628999999999@s.whatsapp.net',
            'body' => 'Halo',
            'timestamp' => '2026-11-29T05:00:00Z',
        ],
    ])->assertStatus(202);

    expect(WhatsAppChat::sole()->whatsapp_device_id)->toBe($device->id)
        ->and(WhatsAppMessage::count())->toBe(1);
});

test('marks the device disconnected when gowa reports it logged out', function (string $event, array $payload) {
    $device = WhatsAppDevice::factory()->create(['status' => WhatsAppDeviceStatus::Connected]);

    postSignedWebhook($this, [
        'event' => $event,
        'device_id' => '6281111111111@s.whatsapp.net',
        'session_id' => $device->gowa_device_id,
        'timestamp' => '2026-11-29T05:00:00Z',
        'payload' => $payload,
    ])->assertStatus(202);

    expect($device->refresh()->status)->toBe(WhatsAppDeviceStatus::Disconnected);
})->with([
    'logged out' => ['device.logged_out', ['code' => 401, 'reason' => 'logged out from another device']],
    'temporary ban' => ['device.temporary_ban', ['code' => 101, 'reason' => 'too many messages', 'expires_in_seconds' => 86400]],
]);

test('a later logout with the same reason is not treated as a duplicate', function () {
    $device = WhatsAppDevice::factory()->create(['status' => WhatsAppDeviceStatus::Connected]);
    $logout = fn (string $timestamp): array => [
        'event' => 'device.logged_out',
        'device_id' => '6281111111111@s.whatsapp.net',
        'session_id' => $device->gowa_device_id,
        'timestamp' => $timestamp,
        'payload' => ['code' => 401, 'reason' => 'logged out from another device'],
    ];

    postSignedWebhook($this, $logout('2026-11-29T05:00:00Z'))->assertStatus(202);
    $device->update(['status' => WhatsAppDeviceStatus::Connected]);

    postSignedWebhook($this, $logout('2026-12-02T08:00:00Z'))->assertStatus(202);

    expect($device->refresh()->status)->toBe(WhatsAppDeviceStatus::Disconnected)
        ->and(WhatsAppWebhookEvent::count())->toBe(2);
});

test('rejects a webhook with an invalid signature', function () {
    $device = WhatsAppDevice::factory()->create();

    postSignedWebhook($this, messageWebhookPayload($device), 'wrong-secret')
        ->assertStatus(401);

    expect(WhatsAppWebhookEvent::count())->toBe(0);
});

test('rejects a webhook without a signature header', function () {
    $device = WhatsAppDevice::factory()->create();

    postSignedWebhook($this, messageWebhookPayload($device), null)
        ->assertStatus(401);

    expect(WhatsAppWebhookEvent::count())->toBe(0);
});

test('rejects every webhook when the secret is not configured', function () {
    config(['whatsapp.webhook_secret' => '']);

    $device = WhatsAppDevice::factory()->create();

    postSignedWebhook($this, messageWebhookPayload($device), 'secret')
        ->assertStatus(403);

    expect(WhatsAppWebhookEvent::count())->toBe(0);
});

test('marks unknown device events as processed without creating chats', function () {
    postSignedWebhook($this, [
        'event' => 'message',
        'device_id' => 'unknown-device',
        'payload' => [
            'id' => 'WA-X',
            'chat_id' => '628999999999@s.whatsapp.net',
            'body' => 'Halo',
        ],
    ])->assertStatus(202);

    expect(WhatsAppWebhookEvent::sole()->processed_at)->not->toBeNull()
        ->and(WhatsAppChat::count())->toBe(0);
});

test('stores media metadata from a document webhook', function () {
    $device = WhatsAppDevice::factory()->create();

    postSignedWebhook($this, messageWebhookPayload($device, [
        'id' => 'WA-DOC-1',
        'body' => '',
        'document' => [
            'filename' => 'invoice.pdf',
            'url' => 'https://mmg.whatsapp.net/invoice.pdf',
        ],
    ]))->assertStatus(202);

    $message = WhatsAppMessage::sole();

    expect($message->type)->toBe('document')
        ->and($message->media_filename)->toBe('invoice.pdf');
});

test('does not downgrade a read message status on delayed ack', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
    ]);
    $message = WhatsAppMessage::factory()->for($chat, 'chat')->outgoing()->create([
        'gowa_message_id' => 'WA-OUT-READ',
        'status' => WhatsAppMessageStatus::Read,
    ]);

    postSignedWebhook($this, [
        'event' => 'message.ack',
        'device_id' => '6281111111111@s.whatsapp.net',
        'session_id' => $device->gowa_device_id,
        'payload' => [
            'receipt_type' => 'delivered',
            'ids' => ['WA-OUT-READ'],
            'chat_id' => $chat->jid,
        ],
    ])->assertStatus(202);

    expect($message->refresh()->status)->toBe(WhatsAppMessageStatus::Read);
});

test('echo message webhook does not downgrade status or wipe reply metadata', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
    ]);
    $message = WhatsAppMessage::factory()->for($chat, 'chat')->outgoing()->create([
        'gowa_message_id' => 'WA-OUT-ECHO',
        'status' => WhatsAppMessageStatus::Read,
        'reply_to_message_id' => 'WA-ORIG-1',
        'reply_to_body' => 'Pesan asli',
    ]);

    postSignedWebhook($this, messageWebhookPayload($device, [
        'id' => 'WA-OUT-ECHO',
        'is_from_me' => true,
        'body' => 'Balasan',
        'replied_to_id' => '',
        'quoted_body' => '',
    ]))->assertStatus(202);

    $message->refresh();

    expect($message->status)->toBe(WhatsAppMessageStatus::Read)
        ->and($message->reply_to_message_id)->toBe('WA-ORIG-1')
        ->and($message->reply_to_body)->toBe('Pesan asli');
});

test('out of order older message webhook does not overwrite newer chat preview', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
        'last_message_preview' => 'Pesan terbaru',
        'last_message_at' => '2026-11-29T10:00:00Z',
    ]);

    postSignedWebhook($this, messageWebhookPayload($device, [
        'id' => 'WA-OLD-1',
        'body' => 'Pesan lama',
        'timestamp' => '2026-11-29T09:00:00Z',
    ]))->assertStatus(202);

    $chat->refresh();

    expect($chat->last_message_preview)->toBe('Pesan terbaru')
        ->and($chat->last_message_at?->toIso8601String())->toBe('2026-11-29T10:00:00+00:00');
});

test('outgoing webhook clears unread count for the chat', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
        'unread_count' => 3,
    ]);

    postSignedWebhook($this, messageWebhookPayload($device, [
        'id' => 'WA-FROM-PHONE-1',
        'is_from_me' => true,
        'body' => 'Balas dari HP',
    ]))->assertStatus(202);

    expect($chat->refresh()->unread_count)->toBe(0);
});

test('stores human-readable previews for media webhooks', function () {
    $device = WhatsAppDevice::factory()->create();

    postSignedWebhook($this, messageWebhookPayload($device, [
        'id' => 'WA-IMG-PREVIEW',
        'body' => '',
        'image' => ['url' => 'https://mmg.whatsapp.net/foto.jpg'],
    ]))->assertStatus(202);

    expect(WhatsAppChat::sole()->last_message_preview)->toBe('Gambar');
});
