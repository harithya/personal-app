<?php

use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('archives every selected chat', function () {
    $device = WhatsAppDevice::factory()->create();
    $first = WhatsAppChat::factory()->for($device, 'device')->create();
    $second = WhatsAppChat::factory()->for($device, 'device')->create();
    $untouched = WhatsAppChat::factory()->for($device, 'device')->create();

    $this->postJson(route('app.whatsapp.chats.bulk', ['device' => $device->gowa_device_id]), [
        'action' => 'archive',
        'chats' => [$first->jid, $second->jid],
    ])
        ->assertOk()
        ->assertJsonCount(2, 'chats')
        ->assertJsonPath('chats.0.is_archived', true)
        ->assertJsonPath('chats.1.is_archived', true);

    expect($first->refresh()->archived_at)->not->toBeNull()
        ->and($second->refresh()->archived_at)->not->toBeNull()
        ->and($untouched->refresh()->archived_at)->toBeNull();
});

test('unarchives every selected chat', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create(['archived_at' => now()]);

    $this->postJson(route('app.whatsapp.chats.bulk', ['device' => $device->gowa_device_id]), [
        'action' => 'unarchive',
        'chats' => [$chat->jid],
    ])
        ->assertOk()
        ->assertJsonPath('chats.0.is_archived', false);

    expect($chat->refresh()->archived_at)->toBeNull();
});

test('marks selected chats as read and unread', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create(['unread_count' => 2]);
    WhatsAppMessage::factory()->for($chat, 'chat')->create([
        'direction' => 'incoming',
        'sent_at' => now()->subMinute(),
    ]);

    $url = route('app.whatsapp.chats.bulk', ['device' => $device->gowa_device_id]);

    $this->postJson($url, ['action' => 'read', 'chats' => [$chat->jid]])
        ->assertOk()
        ->assertJsonPath('chats.0.unread_count', 0);

    expect($chat->refresh()->unread_count)->toBe(0);

    $this->postJson($url, ['action' => 'unread', 'chats' => [$chat->jid]])
        ->assertOk()
        ->assertJsonPath('chats.0.unread_count', 1);

    expect($chat->refresh()->unread_count)->toBe(1);
});

test('rejects an unknown bulk action', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create();

    $this->postJson(route('app.whatsapp.chats.bulk', ['device' => $device->gowa_device_id]), [
        'action' => 'delete',
        'chats' => [$chat->jid],
    ])->assertUnprocessable()->assertJsonValidationErrors('action');
});

test('rejects a chat that belongs to another device', function () {
    $device = WhatsAppDevice::factory()->create();
    $otherDevice = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($otherDevice, 'device')->create();

    $this->postJson(route('app.whatsapp.chats.bulk', ['device' => $device->gowa_device_id]), [
        'action' => 'archive',
        'chats' => [$chat->jid],
    ])->assertNotFound();

    expect($chat->refresh()->archived_at)->toBeNull();
});
