<?php

use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;
use App\Repositories\WhatsApp\ChatRepository;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->create());

    config(['whatsapp.base_url' => 'http://gowa.test']);
});

function unreadDevice(): array
{
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
        'last_message_at' => now()->subHour(),
    ]);

    return [$device, $chat];
}

test('device sync reads the chat list from gowa without fetching messages', function () {
    [$device, $chat] = unreadDevice();
    $chat->update(['unread_count' => 2]);

    Http::fake([
        'http://gowa.test/chats*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [[
                'jid' => $chat->jid,
                'name' => $chat->name,
                'last_message_time' => now()->toIso8601String(),
            ]]],
        ]),
    ]);

    $this->getJson(route('app.whatsapp.device.sync', ['device' => $device->gowa_device_id]))
        ->assertOk()
        ->assertJsonPath('chats.0.unread_count', 2)
        ->assertJsonPath('gateway_available', true);

    Http::assertNotSent(fn ($request): bool => str_contains($request->url(), '/messages'));
});

test('device sync counts new incoming messages as unread', function () {
    [$device, $chat] = unreadDevice();

    $read = WhatsAppMessage::factory()->for($chat, 'chat')->create([
        'gowa_message_id' => 'OLD-1',
        'body' => 'Sudah dibaca',
        'sent_at' => now()->subHour(),
    ]);
    $chat->update([
        'last_read_message_id' => $read->id,
        'messages_synced_at' => now()->subHour(),
    ]);

    Http::fake([
        'http://gowa.test/chats*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [[
                'jid' => $chat->jid,
                'name' => $chat->name,
                'last_message_time' => now()->toIso8601String(),
            ]]],
        ]),
        'http://gowa.test/chat/*/messages*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [
                ['id' => 'OLD-1', 'content' => 'Sudah dibaca', 'is_from_me' => false, 'timestamp' => now()->subHour()->toIso8601String()],
                ['id' => 'NEW-1', 'content' => 'Pesan baru', 'is_from_me' => false, 'timestamp' => now()->toIso8601String()],
            ]],
        ]),
    ]);

    $this->getJson(route('app.whatsapp.device.sync', [
        'device' => $device->gowa_device_id,
        'messages' => 1,
    ]))
        ->assertOk()
        ->assertJsonPath('chats.0.unread_count', 1)
        ->assertJsonPath('chats.0.last_message_preview', 'Pesan baru');

    expect($chat->refresh()->unread_count)->toBe(1);
});

test('opening a chat clears its unread badge', function () {
    [$device, $chat] = unreadDevice();
    $chat->update(['unread_count' => 3]);

    WhatsAppMessage::factory()->for($chat, 'chat')->count(3)->create();

    Http::fake([
        'http://gowa.test/chats*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => [[
                'jid' => $chat->jid,
                'name' => $chat->name,
                'last_message_time' => now()->toIso8601String(),
            ]]],
        ]),
        'http://gowa.test/chat/*/messages*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['data' => []],
        ]),
    ]);

    $this->get(route('app.whatsapp.chat', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('chats.0.unread_count', 0)
            ->where('activeChat.jid', $chat->jid));

    expect($chat->refresh()->unread_count)->toBe(0)
        ->and($chat->last_read_message_id)->not->toBeNull();
});

test('the open conversation does not keep its own unread badge', function () {
    [$device, $chat] = unreadDevice();

    Http::fake([
        'http://gowa.test/*' => Http::response(['code' => 'SUCCESS', 'results' => ['data' => []]]),
    ]);

    WhatsAppMessage::factory()->for($chat, 'chat')->create(['gowa_message_id' => 'NEW-2']);

    $this->getJson(route('app.whatsapp.sync', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
        'fresh' => 1,
    ]))
        ->assertOk()
        ->assertJsonPath('chats.0.unread_count', 0);

    expect($chat->refresh()->unread_count)->toBe(0);
});

test('a prefetched chat page does not clear the unread badge', function () {
    [$device, $chat] = unreadDevice();
    $chat->update([
        'unread_count' => 2,
        'last_message_at' => now()->subHour(),
        'messages_synced_at' => now(),
    ]);

    WhatsAppMessage::factory()->for($chat, 'chat')->count(2)->create();

    Http::fake();

    $this->get(route('app.whatsapp.chat', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]), ['X-Inertia-Prefetch' => 'true'])
        ->assertOk();

    expect($chat->refresh()->unread_count)->toBe(2)
        ->and($chat->last_read_message_id)->toBeNull();

    Http::assertNothingSent();
});

test('marking a chat unread leaves only its newest incoming message unread', function () {
    [$device, $chat] = unreadDevice();
    $chat->update(['messages_synced_at' => now(), 'last_message_at' => now()]);

    $older = WhatsAppMessage::factory()->for($chat, 'chat')->create(['sent_at' => now()->subMinutes(5)]);
    $newer = WhatsAppMessage::factory()->for($chat, 'chat')->create(['sent_at' => now()]);
    $chat->update(['unread_count' => 0, 'last_read_message_id' => $newer->id]);

    $this->postJson(route('app.whatsapp.chat.unread', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]))
        ->assertOk()
        ->assertJsonPath('chat.unread_count', 1);

    expect($chat->refresh()->last_read_message_id)->toBe($older->id)
        ->and($chat->unread_count)->toBe(1);
});

test('a chat marked unread keeps the badge when unread is recounted', function () {
    [$device, $chat] = unreadDevice();
    $chat->update(['messages_synced_at' => now(), 'last_message_at' => now()]);

    WhatsAppMessage::factory()->for($chat, 'chat')->count(3)->create();
    $chat->update(['unread_count' => 0]);

    $this->postJson(route('app.whatsapp.chat.unread', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]))->assertOk();

    app(ChatRepository::class)->refreshUnread($chat->refresh());

    expect($chat->refresh()->unread_count)->toBe(1);
});

test('marking a chat without incoming messages does nothing', function () {
    [$device, $chat] = unreadDevice();
    $chat->update(['messages_synced_at' => now(), 'last_message_at' => now(), 'unread_count' => 0]);

    WhatsAppMessage::factory()->for($chat, 'chat')->count(2)->outgoing()->create();

    $this->postJson(route('app.whatsapp.chat.unread', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]))
        ->assertOk()
        ->assertJsonPath('chat.unread_count', 0);

    expect($chat->refresh()->last_read_message_id)->toBeNull();
});

test('backfilled older history does not come back as unread', function () {
    [$device, $chat] = unreadDevice();

    $read = WhatsAppMessage::factory()->for($chat, 'chat')->create([
        'gowa_message_id' => 'LIVE-1',
        'body' => 'Sudah dibaca',
        'sent_at' => now()->subMinutes(5),
    ]);
    $chat->update(['last_read_message_id' => $read->id, 'unread_count' => 0]);

    // Imported later, so it gets a higher id, but it is older than the read message.
    WhatsAppMessage::factory()->for($chat, 'chat')->create([
        'gowa_message_id' => 'HISTORY-1',
        'body' => 'Riwayat lama',
        'sent_at' => now()->subDay(),
    ]);

    app(ChatRepository::class)->refreshUnread($chat);

    expect($chat->refresh()->unread_count)->toBe(0);
});

test('marking a chat read points at the newest message by time, not by id', function () {
    [$device, $chat] = unreadDevice();

    $newest = WhatsAppMessage::factory()->for($chat, 'chat')->create([
        'gowa_message_id' => 'LIVE-1',
        'sent_at' => now()->subMinute(),
    ]);
    WhatsAppMessage::factory()->for($chat, 'chat')->create([
        'gowa_message_id' => 'HISTORY-1',
        'sent_at' => now()->subDay(),
    ]);

    app(ChatRepository::class)->markRead($chat);

    expect($chat->refresh()->last_read_message_id)->toBe($newest->id);
});

test('archived chats do not count toward notification unread', function () {
    $device = WhatsAppDevice::factory()->create();

    WhatsAppChat::factory()->for($device, 'device')->create(['unread_count' => 2]);
    WhatsAppChat::factory()->for($device, 'device')->create([
        'unread_count' => 5,
        'archived_at' => now(),
    ]);

    Http::fake();

    $this->getJson(route('app.whatsapp.device.sync', ['device' => $device->gowa_device_id]))
        ->assertOk()
        ->assertJsonPath('unread_total', 2);

    $this->get(route('app.whatsapp'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('unreadTotal', 2)
            ->where('devices.0.unread_count', 7));
});

test('notifications endpoint returns global unread state and ignores archived chats', function () {
    $first = WhatsAppDevice::factory()->create();
    $second = WhatsAppDevice::factory()->create();

    $activeChat = WhatsAppChat::factory()->for($first, 'device')->create(['unread_count' => 2]);
    $unreadMessage = WhatsAppMessage::factory()->for($activeChat, 'chat')->create([
        'direction' => 'incoming',
        'sent_at' => now()->subMinute(),
    ]);

    $archivedChat = WhatsAppChat::factory()->for($second, 'device')->create([
        'unread_count' => 5,
        'archived_at' => now(),
    ]);
    WhatsAppMessage::factory()->for($archivedChat, 'chat')->create([
        'direction' => 'incoming',
        'sent_at' => now(),
    ]);

    $this->getJson(route('app.whatsapp.notifications'))
        ->assertOk()
        ->assertJsonPath('unread_total', 2)
        ->assertJsonPath('latest_unread_id', $unreadMessage->id)
        ->assertJsonPath('latest_incoming_id', $unreadMessage->id);
});

test('device sync includes latest unread and incoming ids', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create(['unread_count' => 1]);
    $incoming = WhatsAppMessage::factory()->for($chat, 'chat')->create([
        'direction' => 'incoming',
        'sent_at' => now()->subMinute(),
    ]);

    Http::fake([
        'http://gowa.test/chats*' => Http::response(['code' => 'SUCCESS', 'results' => ['data' => []]]),
    ]);

    $this->getJson(route('app.whatsapp.device.sync', ['device' => $device->gowa_device_id]))
        ->assertOk()
        ->assertJsonPath('unread_total', 1)
        ->assertJsonPath('latest_unread_id', $incoming->id)
        ->assertJsonPath('latest_incoming_id', $incoming->id);
});

test('inertia pages share global whatsapp notification state', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create(['unread_count' => 3]);
    $incoming = WhatsAppMessage::factory()->for($chat, 'chat')->create([
        'direction' => 'incoming',
        'sent_at' => now()->subMinute(),
    ]);

    $this->get(route('app.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('whatsappNotifications.unread_total', 3)
            ->where('whatsappNotifications.latest_unread_id', $incoming->id)
            ->where('whatsappNotifications.latest_incoming_id', $incoming->id));
});
