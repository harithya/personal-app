<?php

use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppLabel;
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

test('adds labels to every selected chat without removing existing labels', function () {
    $device = WhatsAppDevice::factory()->create();
    $first = WhatsAppChat::factory()->for($device, 'device')->create();
    $second = WhatsAppChat::factory()->for($device, 'device')->create();

    $existing = WhatsAppLabel::factory()->create();
    $added = WhatsAppLabel::factory()->create();
    $first->labels()->attach($existing);

    $this->postJson(route('app.whatsapp.chats.bulk', ['device' => $device->gowa_device_id]), [
        'action' => 'label',
        'labels' => [$added->id],
        'chats' => [$first->jid, $second->jid],
    ])
        ->assertOk()
        ->assertJsonCount(2, 'chats');

    expect($first->refresh()->labels->pluck('id')->all())->toContain($existing->id, $added->id)
        ->and($second->refresh()->labels->pluck('id')->all())->toBe([$added->id]);
});

test('rejects labels that belong to another user', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create();
    $foreign = WhatsAppLabel::factory()->for(User::factory(), 'user')->create();

    $this->postJson(route('app.whatsapp.chats.bulk', ['device' => $device->gowa_device_id]), [
        'action' => 'label',
        'labels' => [$foreign->id],
        'chats' => [$chat->jid],
    ])->assertUnprocessable()->assertJsonValidationErrors('labels.0');

    expect($chat->refresh()->labels)->toHaveCount(0);
});

test('removes every label when no labels are given', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create();
    $existing = WhatsAppLabel::factory()->create();

    $chat->labels()->attach($existing);

    $this->postJson(route('app.whatsapp.chats.bulk', ['device' => $device->gowa_device_id]), [
        'action' => 'label',
        'labels' => [],
        'chats' => [$chat->jid],
    ])
        ->assertOk()
        ->assertJsonPath('chats.0.labels', []);

    expect($chat->refresh()->labels)->toHaveCount(0);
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
