<?php

use App\Enums\WhatsAppDeviceStatus;
use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->actingAs(User::factory()->create());

    config(['whatsapp.base_url' => 'http://gowa.test']);
});

function starredChat(): WhatsAppChat
{
    $device = WhatsAppDevice::factory()->create();

    return WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
    ]);
}

test('stars and unstars a message through gowa', function () {
    $chat = starredChat();
    $message = WhatsAppMessage::factory()->for($chat, 'chat')->create([
        'gowa_message_id' => 'GOWA-STAR-1',
    ]);

    Http::fake([
        'http://gowa.test/message/GOWA-STAR-1/star' => Http::response([
            'code' => 'SUCCESS',
            'message' => 'Starred',
        ]),
        'http://gowa.test/message/GOWA-STAR-1/unstar' => Http::response([
            'code' => 'SUCCESS',
            'message' => 'Unstarred',
        ]),
    ]);

    $url = route('app.whatsapp.messages.star', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
        'message' => $message->id,
    ]);

    $this->putJson($url, ['starred' => true])
        ->assertOk()
        ->assertJsonPath('message.is_starred', true);

    expect($message->refresh()->is_starred)->toBeTrue()
        ->and($message->starred_at)->not->toBeNull();

    $this->putJson($url, ['starred' => false])
        ->assertOk()
        ->assertJsonPath('message.is_starred', false);

    expect($message->refresh()->is_starred)->toBeFalse()
        ->and($message->starred_at)->toBeNull();

    Http::assertSent(fn ($request): bool => $request->url() === 'http://gowa.test/message/GOWA-STAR-1/star'
        && $request['phone'] === $chat->jid);

    Http::assertSent(fn ($request): bool => $request->url() === 'http://gowa.test/message/GOWA-STAR-1/unstar'
        && $request['phone'] === $chat->jid);
});

test('clears every star for the device', function () {
    $chat = starredChat();
    $otherChat = WhatsAppChat::factory()->for($chat->device, 'device')->create();
    $otherDevice = WhatsAppDevice::factory()->create();
    $otherDeviceChat = WhatsAppChat::factory()->for($otherDevice, 'device')->create();

    $first = WhatsAppMessage::factory()->for($chat, 'chat')->create([
        'gowa_message_id' => 'GOWA-STAR-1',
        'is_starred' => true,
        'starred_at' => now(),
    ]);
    $second = WhatsAppMessage::factory()->for($otherChat, 'chat')->create([
        'gowa_message_id' => 'GOWA-STAR-2',
        'is_starred' => true,
        'starred_at' => now(),
    ]);
    $foreign = WhatsAppMessage::factory()->for($otherDeviceChat, 'chat')->create([
        'is_starred' => true,
        'starred_at' => now(),
    ]);

    Http::fake([
        'http://gowa.test/*' => Http::response(['code' => 'SUCCESS', 'message' => 'Unstarred']),
    ]);

    $this->deleteJson(route('app.whatsapp.device.starred.clear', ['device' => $chat->device->gowa_device_id]))
        ->assertOk()
        ->assertJsonPath('removed', 2);

    expect($first->refresh()->is_starred)->toBeFalse()
        ->and($first->starred_at)->toBeNull()
        ->and($second->refresh()->is_starred)->toBeFalse()
        ->and($foreign->refresh()->is_starred)->toBeTrue();

    Http::assertSentCount(2);
});

test('clears stars locally when the device is disconnected', function () {
    $chat = starredChat();
    $chat->device->update(['status' => WhatsAppDeviceStatus::Disconnected]);
    $message = WhatsAppMessage::factory()->for($chat, 'chat')->create([
        'is_starred' => true,
        'starred_at' => now(),
    ]);

    Http::fake();

    $this->deleteJson(route('app.whatsapp.device.starred.clear', ['device' => $chat->device->gowa_device_id]))
        ->assertOk()
        ->assertJsonPath('removed', 1);

    expect($message->refresh()->is_starred)->toBeFalse();

    Http::assertNothingSent();
});

test('lists starred messages for the device with their chat', function () {
    $chat = starredChat();
    $otherChat = WhatsAppChat::factory()->for($chat->device, 'device')->create();
    $otherDevice = WhatsAppDevice::factory()->create();
    $otherDeviceChat = WhatsAppChat::factory()->for($otherDevice, 'device')->create();

    $starred = WhatsAppMessage::factory()->for($chat, 'chat')->create([
        'body' => 'Pesan penting',
        'is_starred' => true,
        'starred_at' => now(),
    ]);
    WhatsAppMessage::factory()->for($chat, 'chat')->create(['body' => 'Biasa']);
    WhatsAppMessage::factory()->for($otherChat, 'chat')->create(['is_starred' => true, 'starred_at' => now()]);
    WhatsAppMessage::factory()->for($otherDeviceChat, 'chat')->create(['is_starred' => true, 'starred_at' => now()]);

    $this->getJson(route('app.whatsapp.device.starred', ['device' => $chat->device->gowa_device_id]))
        ->assertOk()
        ->assertJsonCount(2, 'messages')
        ->assertJsonFragment([
            'id' => $starred->id,
            'body' => 'Pesan penting',
            'name' => $chat->name,
        ]);
});

test('returns 404 for a message outside the chat', function () {
    $chat = starredChat();
    $otherChat = WhatsAppChat::factory()->for($chat->device, 'device')->create();
    $message = WhatsAppMessage::factory()->for($otherChat, 'chat')->create(['gowa_message_id' => 'OTHER']);

    $this->putJson(route('app.whatsapp.messages.star', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
        'message' => $message->id,
    ]), ['starred' => true])->assertNotFound();
});
