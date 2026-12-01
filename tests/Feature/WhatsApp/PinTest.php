<?php

use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function pinChat(): WhatsAppChat
{
    $device = WhatsAppDevice::factory()->create();

    return WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
        'last_message_at' => now()->subHour(),
    ]);
}

test('pins and unpins a chat', function () {
    $chat = pinChat();

    $url = route('app.whatsapp.chat.pin', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]);

    $this->putJson($url, ['pinned' => true])
        ->assertOk()
        ->assertJsonPath('chat.is_pinned', true);

    expect($chat->refresh()->pinned_at)->not->toBeNull();

    $this->putJson($url, ['pinned' => false])
        ->assertOk()
        ->assertJsonPath('chat.is_pinned', false);

    expect($chat->refresh()->pinned_at)->toBeNull();
});

test('lists pinned chats before the rest', function () {
    $pinned = pinChat();
    $pinned->update(['pinned_at' => now()->subMinute()]);

    $regular = WhatsAppChat::factory()->for($pinned->device, 'device')->create([
        'jid' => '628987654321@s.whatsapp.net',
        'last_message_at' => now(),
    ]);

    $this->get(route('app.whatsapp.device', ['device' => $pinned->device->gowa_device_id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('chats.0.id', $pinned->id)
            ->where('chats.0.is_pinned', true)
            ->where('chats.1.id', $regular->id)
            ->where('chats.1.is_pinned', false));
});

test('requires the pinned flag', function () {
    $chat = pinChat();

    $this->putJson(route('app.whatsapp.chat.pin', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('pinned');
});
