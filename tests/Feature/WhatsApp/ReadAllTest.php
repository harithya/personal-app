<?php

use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('marks every chat of the device as read', function () {
    $device = WhatsAppDevice::factory()->create();
    $first = WhatsAppChat::factory()->for($device, 'device')->create(['unread_count' => 3]);
    $second = WhatsAppChat::factory()->for($device, 'device')->create(['unread_count' => 1]);

    WhatsAppMessage::factory()->for($first, 'chat')->count(3)->create();
    WhatsAppMessage::factory()->for($second, 'chat')->create();

    $otherDevice = WhatsAppDevice::factory()->create();
    $otherChat = WhatsAppChat::factory()->for($otherDevice, 'device')->create(['unread_count' => 2]);

    $this->postJson(route('app.whatsapp.device.read-all', ['device' => $device->gowa_device_id]))
        ->assertOk()
        ->assertJsonCount(2, 'chats')
        ->assertJsonPath('chats.0.unread_count', 0)
        ->assertJsonPath('chats.1.unread_count', 0);

    expect($first->refresh()->unread_count)->toBe(0)
        ->and($first->last_read_message_id)->not->toBeNull()
        ->and($second->refresh()->unread_count)->toBe(0)
        ->and($otherChat->refresh()->unread_count)->toBe(2);
});

test('returns 404 for an unknown device', function () {
    $this->postJson(route('app.whatsapp.device.read-all', ['device' => 'unknown']))
        ->assertNotFound();
});
