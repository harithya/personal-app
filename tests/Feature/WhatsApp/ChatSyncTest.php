<?php

use App\Enums\WhatsAppDeviceStatus;
use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\MessageService;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('returns chats and recent messages without calling gowa', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
        'last_message_preview' => 'Halo',
        'last_message_at' => '2026-11-28T10:00:00+00:00',
        'messages_synced_at' => '2026-11-28T10:00:05+00:00',
    ]);
    WhatsAppMessage::factory()->for($chat, 'chat')->create(['body' => 'Halo']);

    Http::fake();

    $this->getJson(route('app.whatsapp.sync', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]))
        ->assertOk()
        ->assertJsonPath('chat.jid', $chat->jid)
        ->assertJsonPath('chats.0.jid', $chat->jid)
        ->assertJsonPath('messages.0.body', 'Halo');

    Http::assertNothingSent();
});

test('returns only the latest messages', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create();

    foreach (range(1, 60) as $index) {
        WhatsAppMessage::factory()->for($chat, 'chat')->create([
            'body' => 'Pesan '.$index,
            'sent_at' => now()->subMinutes(60 - $index),
        ]);
    }

    $response = $this->getJson(route('app.whatsapp.sync', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]))->assertOk();

    expect($response->json('messages'))->toHaveCount(50)
        ->and($response->json('messages.0.body'))->toBe('Pesan 11')
        ->and($response->json('messages.49.body'))->toBe('Pesan 60');
});

test('orders recent messages by time even when older history was stored later', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create();

    WhatsAppMessage::factory()->for($chat, 'chat')->create(['body' => 'Baru', 'sent_at' => now()->subMinute()]);
    WhatsAppMessage::factory()->for($chat, 'chat')->create(['body' => 'Lama', 'sent_at' => now()->subDay()]);

    $this->getJson(route('app.whatsapp.sync', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]))
        ->assertOk()
        ->assertJsonPath('messages.0.body', 'Lama')
        ->assertJsonPath('messages.1.body', 'Baru');
});

test('returns a 404 when the chat is unknown', function () {
    $device = WhatsAppDevice::factory()->disconnected()->create();

    $this->getJson(route('app.whatsapp.sync', [
        'device' => $device->gowa_device_id,
        'chat' => '628999999999@s.whatsapp.net',
    ]))->assertNotFound();
});

test('returns a freshly sent message on the next sync', function () {
    config(['whatsapp.base_url' => 'http://gowa.test']);

    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
    ]);

    Http::fake([
        'http://gowa.test/send/message' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['message_id' => 'GOWA-SYNC-1', 'status' => 'sent'],
        ]),
    ]);

    $this->postJson(route('app.whatsapp.messages.store', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]), ['body' => 'hii'])->assertCreated();

    $this->getJson(route('app.whatsapp.sync', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]))
        ->assertOk()
        ->assertJsonPath('messages.0.body', 'hii')
        ->assertJsonPath('messages.0.status', 'sent')
        ->assertJsonPath('messages.0.is_outgoing', true)
        ->assertJsonPath('chats.0.last_message_preview', 'hii');
});

test('fresh sync pulls new messages from gowa', function () {
    config(['whatsapp.base_url' => 'http://gowa.test']);

    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
        'name' => 'Dewi Lestari',
    ]);

    Http::fake([
        'http://gowa.test/chats*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [['jid' => $chat->jid, 'name' => $chat->name, 'last_message_time' => '2026-11-28T10:00:00Z']]],
        ]),
        'http://gowa.test/chat/*/messages*' => Http::response([
            'code' => 'SUCCESS',
            'results' => [
                'data' => [
                    ['id' => 'MSG-NEW', 'content' => 'Pesan baru dari HP', 'is_from_me' => false, 'timestamp' => '2026-11-28T10:00:00Z'],
                ],
            ],
        ]),
    ]);

    $this->getJson(route('app.whatsapp.sync', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
        'fresh' => 1,
    ]))
        ->assertOk()
        ->assertJsonPath('messages.0.body', 'Pesan baru dari HP')
        ->assertJsonPath('gateway_available', true)
        ->assertJsonPath('chats.0.last_message_preview', 'Pesan baru dari HP');

    expect(WhatsAppMessage::count())->toBe(1);

    Http::assertSent(fn ($request): bool => str_contains($request->url(), '/chat/'));
});

test('fresh sync falls back to stored messages when gowa fails', function () {
    config(['whatsapp.base_url' => 'http://gowa.test']);

    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create();
    WhatsAppMessage::factory()->for($chat, 'chat')->create(['body' => 'Tersimpan']);

    Http::fake([
        'http://gowa.test/*' => Http::response(['code' => 'INTERNAL_SERVER_ERROR'], 500),
    ]);

    $this->getJson(route('app.whatsapp.sync', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
        'fresh' => 1,
    ]))
        ->assertOk()
        ->assertJsonPath('messages.0.body', 'Tersimpan')
        ->assertJsonPath('gateway_available', false);
});

test('backfills messages for chats that were never synced', function () {
    config(['whatsapp.base_url' => 'http://gowa.test']);

    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
        'last_message_at' => '2026-11-28T10:00:00+00:00',
    ]);

    Http::fake([
        'http://gowa.test/chats*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [[
                'jid' => $chat->jid,
                'name' => $chat->name,
                'last_message_time' => '2026-11-28T10:00:00+00:00',
            ]]],
        ]),
        'http://gowa.test/chat/*/messages*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [[
                'id' => 'HISTORY-1',
                'content' => 'Pesan lama',
                'is_from_me' => false,
                'timestamp' => '2026-11-28T10:00:00+00:00',
            ]]],
        ]),
    ]);

    $this->getJson(route('app.whatsapp.device.sync', [
        'device' => $device->gowa_device_id,
        'messages' => 1,
    ]))
        ->assertOk()
        ->assertJsonPath('chats.0.last_message_preview', 'Pesan lama')
        ->assertJsonPath('chats.0.unread_count', 0);

    expect($chat->refresh()->messages_synced_at)->not->toBeNull()
        ->and(WhatsAppMessage::count())->toBe(1);
});

test('does not refetch messages for chats that are already synced', function () {
    config(['whatsapp.base_url' => 'http://gowa.test']);

    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
        'last_message_at' => '2026-11-28T10:00:00+00:00',
    ]);

    $messageCalls = 0;

    Http::fake([
        'http://gowa.test/chats*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [[
                'jid' => $chat->jid,
                'name' => $chat->name,
                'last_message_time' => '2026-11-28T10:00:00+00:00',
            ]]],
        ]),
        'http://gowa.test/chat/*/messages*' => function () use (&$messageCalls) {
            $messageCalls++;

            return Http::response(['code' => 'SUCCESS', 'results' => ['data' => []]]);
        },
    ]);

    $uri = route('app.whatsapp.device.sync', [
        'device' => $device->gowa_device_id,
        'messages' => 1,
    ]);

    $this->getJson($uri)->assertOk();
    $this->getJson($uri)->assertOk();

    expect($messageCalls)->toBe(1);
});

test('device sync adds conversations that only exist on gowa', function () {
    config(['whatsapp.base_url' => 'http://gowa.test']);

    $device = WhatsAppDevice::factory()->create();

    Http::fake([
        'http://gowa.test/chats*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [[
                'jid' => '628111222333@s.whatsapp.net',
                'name' => 'Nomor Baru',
                'last_message_time' => now()->toIso8601String(),
            ]]],
        ]),
    ]);

    $this->getJson(route('app.whatsapp.device.sync', [
        'device' => $device->gowa_device_id,
    ]))
        ->assertOk()
        ->assertJsonPath('chats.0.jid', '628111222333@s.whatsapp.net')
        ->assertJsonPath('chats.0.name', 'Nomor Baru');

    $this->assertDatabaseHas('whatsapp_chats', [
        'whatsapp_device_id' => $device->id,
        'jid' => '628111222333@s.whatsapp.net',
    ]);

    Http::assertNotSent(fn ($request): bool => str_contains($request->url(), '/messages'));
});

test('backfills messages even when a fast chat list poll already advanced the timestamp', function () {
    config(['whatsapp.base_url' => 'http://gowa.test']);

    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
        'last_message_at' => '2026-11-28T09:00:00+00:00',
        'messages_synced_at' => '2026-11-28T09:00:00+00:00',
        'last_message_preview' => null,
    ]);

    Http::fake([
        'http://gowa.test/chats*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [[
                'jid' => $chat->jid,
                'name' => $chat->name,
                'last_message_time' => '2026-11-28T10:00:00+00:00',
            ]]],
        ]),
        'http://gowa.test/chat/*/messages*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [[
                'id' => 'NEW-1',
                'content' => 'Pesan baru',
                'is_from_me' => false,
                'timestamp' => '2026-11-28T10:00:00+00:00',
            ]]],
        ]),
    ]);

    $listUri = route('app.whatsapp.device.sync', ['device' => $device->gowa_device_id]);
    $messagesUri = route('app.whatsapp.device.sync', [
        'device' => $device->gowa_device_id,
        'messages' => 1,
    ]);

    // The fast poll only refreshes the chat list, so it moves last_message_at
    // without pulling messages.
    $this->getJson($listUri)->assertOk()
        ->assertJsonPath('chats.0.last_message_preview', null);

    // The slower poll must still notice that the stored messages are older.
    $this->getJson($messagesUri)->assertOk()
        ->assertJsonPath('chats.0.last_message_preview', 'Pesan baru');

    expect(WhatsAppMessage::count())->toBe(1);
});

test('device sync refreshes a stale pairing status before listing chats', function () {
    config(['whatsapp.base_url' => 'http://gowa.test']);

    $device = WhatsAppDevice::factory()->pairing()->create();

    Http::fake([
        'http://gowa.test/app/status' => Http::response([
            'code' => 'SUCCESS',
            'results' => [
                'is_connected' => true,
                'is_logged_in' => true,
                'jid' => '628123456789@s.whatsapp.net',
            ],
        ]),
        'http://gowa.test/chats*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [[
                'jid' => '628111222333@s.whatsapp.net',
                'name' => 'Chat Baru',
                'last_message_time' => '2026-11-30T10:00:00Z',
            ]]],
        ]),
    ]);

    $this->getJson(route('app.whatsapp.device.sync', ['device' => $device->gowa_device_id]))
        ->assertOk()
        ->assertJsonPath('chats.0.name', 'Chat Baru');

    expect($device->refresh()->status)->toBe(WhatsAppDeviceStatus::Connected);
});

test('device sync keeps working when the status check fails', function () {
    config(['whatsapp.base_url' => 'http://gowa.test']);

    $device = WhatsAppDevice::factory()->pairing()->create();

    WhatsAppChat::factory()->for($device, 'device')->create(['name' => 'Tersimpan']);

    Http::fake([
        'http://gowa.test/app/status' => Http::response(['code' => 'INTERNAL_SERVER_ERROR'], 500),
    ]);

    $this->getJson(route('app.whatsapp.device.sync', ['device' => $device->gowa_device_id]))
        ->assertOk()
        ->assertJsonPath('chats.0.name', 'Tersimpan');

    expect($device->refresh()->status)->toBe(WhatsAppDeviceStatus::Pairing);
});

test('stores gateway timestamps in utc', function () {
    config(['whatsapp.base_url' => 'http://gowa.test']);

    $device = WhatsAppDevice::factory()->create();

    Http::fake([
        'http://gowa.test/chats*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [[
                'jid' => '628123456789@s.whatsapp.net',
                'name' => 'Waktu UTC',
                'last_message_time' => '2026-11-28T10:00:00+07:00',
            ]]],
        ]),
        'http://gowa.test/chat/*/messages*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [[
                'id' => 'UTC-1',
                'content' => 'Pesan UTC',
                'is_from_me' => false,
                'timestamp' => '2026-11-28T10:00:00+07:00',
            ]]],
        ]),
    ]);

    $this->getJson(route('app.whatsapp.device.sync', [
        'device' => $device->gowa_device_id,
        'messages' => 1,
    ]))->assertOk();

    $chat = WhatsAppChat::query()->firstOrFail();
    $message = WhatsAppMessage::query()->firstOrFail();

    expect($chat->last_message_at?->toIso8601String())->toBe('2026-11-28T03:00:00+00:00')
        ->and($message->sent_at->toIso8601String())->toBe('2026-11-28T03:00:00+00:00');
});

test('device sync ignores status broadcasts and channels', function () {
    config(['whatsapp.base_url' => 'http://gowa.test']);

    $device = WhatsAppDevice::factory()->create();

    Http::fake([
        'http://gowa.test/chats*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [
                ['jid' => '628111222333@s.whatsapp.net', 'name' => 'Teman'],
                ['jid' => 'status@broadcast', 'name' => 'Status'],
                ['jid' => '120363000000000099@newsletter', 'name' => 'Channel'],
            ]],
        ]),
    ]);

    $this->getJson(route('app.whatsapp.device.sync', ['device' => $device->gowa_device_id]))
        ->assertOk()
        ->assertJsonCount(1, 'chats')
        ->assertJsonPath('chats.0.jid', '628111222333@s.whatsapp.net');

    expect(WhatsAppChat::count())->toBe(1);
});

test('refreshes the open chat when its stored messages are behind the chat list', function () {
    config(['whatsapp.base_url' => 'http://gowa.test']);

    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
        'last_message_at' => '2026-11-28T10:00:00+00:00',
        'messages_synced_at' => '2026-11-28T09:55:00+00:00',
    ]);

    Http::fake([
        'http://gowa.test/chat/*/messages*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [[
                'id' => 'NEW-1',
                'content' => 'Pesan baru',
                'is_from_me' => false,
                'timestamp' => '2026-11-28T10:00:00+00:00',
            ]]],
        ]),
    ]);

    $uri = route('app.whatsapp.sync', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]);

    $this->getJson($uri)->assertOk()
        ->assertJsonPath('messages.0.body', 'Pesan baru');

    // The throttle keeps the four second poll from calling the gateway twice.
    $this->getJson($uri)->assertOk();

    Http::assertSentCount(1);
    expect(WhatsAppMessage::count())->toBe(1);
});

test('does not call gowa for an open chat that is already up to date', function () {
    config(['whatsapp.base_url' => 'http://gowa.test']);

    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
        'last_message_at' => '2026-11-28T10:00:00+00:00',
        'messages_synced_at' => '2026-11-28T10:00:05+00:00',
    ]);

    Http::fake();

    $this->getJson(route('app.whatsapp.sync', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]))->assertOk();

    Http::assertNothingSent();
});

test('device sync keeps polling when one chat fails to refresh', function () {
    config(['whatsapp.base_url' => 'http://gowa.test']);

    $device = WhatsAppDevice::factory()->create();

    $newest = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628111111111@s.whatsapp.net',
        'last_message_at' => '2026-11-29T10:00:00+00:00',
        'messages_synced_at' => null,
    ]);

    WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628222222222@s.whatsapp.net',
        'last_message_at' => '2026-11-28T10:00:00+00:00',
        'messages_synced_at' => null,
    ]);

    Http::fake([
        'http://gowa.test/chats*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [
                ['jid' => $newest->jid, 'name' => $newest->name, 'last_message_time' => '2026-11-29T10:00:00+00:00'],
                ['jid' => '628222222222@s.whatsapp.net', 'name' => 'Chat Lain', 'last_message_time' => '2026-11-28T10:00:00+00:00'],
            ]],
        ]),
    ]);

    $calls = 0;

    $this->mock(MessageService::class, function ($mock) use (&$calls): void {
        $mock->shouldReceive('refreshFromGowa')->andReturnUsing(function () use (&$calls): bool {
            $calls++;

            if ($calls === 1) {
                throw new RuntimeException('Gowa message import blew up');
            }

            return true;
        });
    });

    $this->getJson(route('app.whatsapp.device.sync', [
        'device' => $device->gowa_device_id,
        'messages' => 1,
    ]))
        ->assertOk()
        ->assertJsonPath('gateway_available', false);

    expect($calls)->toBe(2);
});

test('device sync reports unread total across all devices', function () {
    $first = WhatsAppDevice::factory()->create();
    $second = WhatsAppDevice::factory()->create();

    WhatsAppChat::factory()->for($first, 'device')->create(['unread_count' => 2]);
    WhatsAppChat::factory()->for($second, 'device')->create(['unread_count' => 3]);

    Http::fake();

    $this->getJson(route('app.whatsapp.device.sync', ['device' => $first->gowa_device_id]))
        ->assertOk()
        ->assertJsonPath('unread_total', 5);
});

test('first sync backfill preserves webhook unread while marking older history read', function () {
    config(['whatsapp.base_url' => 'http://gowa.test']);

    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
        'unread_count' => 1,
        'last_read_message_id' => null,
        'messages_synced_at' => null,
        'last_message_at' => '2026-11-28T10:05:00+00:00',
    ]);

    WhatsAppMessage::factory()->for($chat, 'chat')->create([
        'gowa_message_id' => 'LIVE-UNREAD-1',
        'body' => 'Pesan baru masuk',
        'sent_at' => '2026-11-28T10:05:00+00:00',
    ]);

    Http::fake([
        'http://gowa.test/chats*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [[
                'jid' => $chat->jid,
                'name' => $chat->name,
                'last_message_time' => '2026-11-28T10:05:00+00:00',
            ]]],
        ]),
        'http://gowa.test/chat/*/messages*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [
                ['id' => 'HIST-1', 'content' => 'Riwayat lama 1', 'is_from_me' => false, 'timestamp' => '2026-11-28T09:00:00+00:00'],
                ['id' => 'HIST-2', 'content' => 'Riwayat lama 2', 'is_from_me' => false, 'timestamp' => '2026-11-28T09:30:00+00:00'],
                ['id' => 'LIVE-UNREAD-1', 'content' => 'Pesan baru masuk', 'is_from_me' => false, 'timestamp' => '2026-11-28T10:05:00+00:00'],
            ]],
        ]),
    ]);

    $this->getJson(route('app.whatsapp.device.sync', [
        'device' => $device->gowa_device_id,
        'messages' => 1,
    ]))
        ->assertOk()
        ->assertJsonPath('chats.0.unread_count', 1);

    expect($chat->refresh()->unread_count)->toBe(1)
        ->and($chat->messages_synced_at)->not->toBeNull();
});

test('device sync and chat sync include device status', function () {
    $device = WhatsAppDevice::factory()->create(['status' => WhatsAppDeviceStatus::Connected]);
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
        'messages_synced_at' => now(),
    ]);

    Http::fake([
        'http://gowa.test/chats*' => Http::response(['code' => 'SUCCESS', 'results' => ['data' => []]]),
    ]);

    $this->getJson(route('app.whatsapp.device.sync', ['device' => $device->gowa_device_id]))
        ->assertOk()
        ->assertJsonPath('device_status', 'connected');

    $this->getJson(route('app.whatsapp.sync', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]))
        ->assertOk()
        ->assertJsonPath('device_status', 'connected');
});
