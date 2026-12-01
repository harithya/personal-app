<?php

use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function archiveChat(): WhatsAppChat
{
    $device = WhatsAppDevice::factory()->create();

    return WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
    ]);
}

test('archives and unarchives a chat', function () {
    $chat = archiveChat();

    $url = route('app.whatsapp.chat.archive', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]);

    $this->putJson($url, ['archived' => true])
        ->assertOk()
        ->assertJsonPath('chat.is_archived', true);

    expect($chat->refresh()->archived_at)->not->toBeNull();

    $this->putJson($url, ['archived' => false])
        ->assertOk()
        ->assertJsonPath('chat.is_archived', false);

    expect($chat->refresh()->archived_at)->toBeNull();
});

test('shares the archive state of every chat with the page', function () {
    $chat = archiveChat();
    $chat->update(['archived_at' => now()]);

    $this->get(route('app.whatsapp.device', ['device' => $chat->device->gowa_device_id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('chats.0.is_archived', true)
            ->whereNot('chats.0.archived_at', null));
});

test('requires the archived flag', function () {
    $chat = archiveChat();

    $this->putJson(route('app.whatsapp.chat.archive', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('archived');
});
