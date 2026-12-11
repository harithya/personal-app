<?php

use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->create());

    config(['whatsapp.base_url' => 'http://gowa.test']);
});

test('syncs chats from gowa when opening a device', function () {
    $device = WhatsAppDevice::factory()->create();

    Http::fake([
        'http://gowa.test/chats*' => Http::response([
            'code' => 'SUCCESS',
            'results' => [
                'data' => [
                    ['jid' => '628123456789@s.whatsapp.net', 'name' => 'Dewi Lestari', 'last_message_time' => '2026-11-28T10:00:00Z'],
                    ['jid' => '120363000000000001@g.us', 'name' => 'Tim Produk'],
                ],
                'pagination' => ['limit' => 100, 'offset' => 0, 'total' => 2],
            ],
        ]),
        'http://gowa.test/chat/*/messages*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => []],
        ]),
    ]);

    $this->get(route('app.whatsapp.device', ['device' => $device->gowa_device_id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('WhatsApp/Index')
            ->where('device', $device->gowa_device_id)
            ->where('activeDevice.gowa_device_id', $device->gowa_device_id)
            ->has('chats', 2)
            ->where('chats.0.name', 'Dewi Lestari')
            ->where('chats.0.is_group', false)
            ->where('chats.1.name', 'Tim Produk')
            ->where('chats.1.is_group', true)
            ->where('gatewayAvailable', true));

    $this->assertDatabaseHas('whatsapp_chats', [
        'whatsapp_device_id' => $device->id,
        'jid' => '628123456789@s.whatsapp.net',
        'is_group' => false,
    ]);

    $this->assertDatabaseHas('whatsapp_chats', [
        'whatsapp_device_id' => $device->id,
        'jid' => '120363000000000001@g.us',
        'is_group' => true,
    ]);
});

test('serves the stored chat list without calling gowa', function () {
    $device = WhatsAppDevice::factory()->create();
    WhatsAppChat::factory()->for($device, 'device')->create(['name' => 'Tersimpan']);

    Http::fake(fn () => throw new ConnectionException('Connection timed out'));

    $this->get(route('app.whatsapp.device', ['device' => $device->gowa_device_id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('chats', 1)
            ->where('chats.0.name', 'Tersimpan')
            ->where('gatewayAvailable', true));

    Http::assertNothingSent();
});

test('skips the gowa call when the device is disconnected', function () {
    $device = WhatsAppDevice::factory()->disconnected()->create();
    WhatsAppChat::factory()->for($device, 'device')->create();

    Http::fake();

    $this->get(route('app.whatsapp.device', ['device' => $device->gowa_device_id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('chats', 1)->where('gatewayAvailable', false));

    Http::assertNothingSent();
});

test('returns a 404 for an unknown chat', function () {
    $device = WhatsAppDevice::factory()->disconnected()->create();

    $this->get(route('app.whatsapp.chat', [
        'device' => $device->gowa_device_id,
        'chat' => '628999999999@s.whatsapp.net',
    ]))->assertNotFound();
});

test('loads messages for the active chat', function () {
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
                    ['id' => 'MSG-1', 'content' => 'Halo', 'is_from_me' => false, 'timestamp' => '2026-11-28T09:00:00Z'],
                    ['id' => 'MSG-2', 'content' => 'Pagi!', 'is_from_me' => true, 'timestamp' => '2026-11-28T09:01:00Z'],
                ],
                'pagination' => ['limit' => 100, 'offset' => 0, 'total' => 2],
            ],
        ]),
    ]);

    $this->get(route('app.whatsapp.chat', ['device' => $device->gowa_device_id, 'chat' => $chat->jid]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('activeChat.jid', $chat->jid)
            ->has('messages', 2)
            ->where('messages.0.body', 'Halo')
            ->where('messages.0.is_outgoing', false)
            ->where('messages.1.body', 'Pagi!')
            ->where('messages.1.is_outgoing', true));

    expect(WhatsAppMessage::count())->toBe(2)
        ->and($chat->refresh()->last_message_preview)->toBe('Pagi!');
});

test('stores the sender of group history messages', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '120363000000000001@g.us',
        'name' => 'Tim Produk',
        'is_group' => true,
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
                    [
                        'id' => 'MSG-GROUP-1',
                        'content' => 'Halo tim',
                        'is_from_me' => false,
                        'sender_jid' => '628111111111@s.whatsapp.net',
                        'sender_display_name' => 'Rizky',
                        'timestamp' => '2026-11-28T09:00:00Z',
                    ],
                ],
                'pagination' => ['limit' => 100, 'offset' => 0, 'total' => 1],
            ],
        ]),
    ]);

    $this->get(route('app.whatsapp.chat', ['device' => $device->gowa_device_id, 'chat' => $chat->jid]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('messages.0.sender_jid', '628111111111@s.whatsapp.net')
            ->where('messages.0.sender_name', 'Rizky'));

    expect(WhatsAppMessage::sole()->sender_name)->toBe('Rizky');
});

test('serves stored messages without calling gowa', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
        'messages_synced_at' => now(),
    ]);
    WhatsAppMessage::factory()->for($chat, 'chat')->create(['body' => 'Halo tersimpan']);

    Http::fake();

    $this->get(route('app.whatsapp.chat', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('messages', 1)
            ->where('messages.0.body', 'Halo tersimpan')
            ->where('gatewayAvailable', true));

    Http::assertNothingSent();
});

test('caps initial chat history to the newest 150 messages', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
        'messages_synced_at' => now(),
    ]);

    foreach (range(1, 160) as $index) {
        WhatsAppMessage::factory()->for($chat, 'chat')->create([
            'body' => 'Pesan '.$index,
            'sent_at' => now()->subMinutes(160 - $index),
        ]);
    }

    Http::fake();

    $this->get(route('app.whatsapp.chat', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('messages', 150)
            ->where('messages.0.body', 'Pesan 11')
            ->where('messages.149.body', 'Pesan 160'));
});
