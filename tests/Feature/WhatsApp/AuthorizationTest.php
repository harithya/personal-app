<?php

use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppLabel;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

test('guests are redirected from the app area', function () {
    $this->get(route('app.whatsapp'))->assertRedirect(route('login'));

    $this->getJson(route('app.whatsapp.devices.index'))->assertUnauthorized();
});

test('the app area is only reachable when authenticated', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('app.whatsapp'))
        ->assertOk();

    expect(Route::has('login'))->toBeTrue();
});

test('devices are scoped to the authenticated user', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($owner);
    $device = WhatsAppDevice::factory()->create(['name' => 'Pribadi']);

    $this->actingAs($other)
        ->getJson(route('app.whatsapp.devices.index'))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->actingAs($other)
        ->get(route('app.whatsapp.device', ['device' => $device->gowa_device_id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('devices', [])
            ->where('activeDevice', null));

    $this->actingAs($other)
        ->getJson(route('app.whatsapp.device.sync', ['device' => $device->gowa_device_id]))
        ->assertNotFound();
});

test('a device created through the app belongs to the current user', function () {
    config(['whatsapp.base_url' => 'http://gowa.test']);

    Http::fake([
        'http://gowa.test/devices' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['device_id' => 'pribadi'],
        ]),
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('app.whatsapp.devices.store'), ['name' => 'Pribadi'])
        ->assertCreated();

    expect(WhatsAppDevice::sole()->user_id)->toBe($user->id);
});

test('chats from another user cannot be resolved', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($owner);
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
    ]);

    $this->actingAs($other)
        ->getJson(route('app.whatsapp.sync', [
            'device' => $device->gowa_device_id,
            'chat' => $chat->jid,
        ]))
        ->assertNotFound();
});

test('labels are scoped to the authenticated user', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($owner);
    $label = WhatsAppLabel::factory()->create(['name' => 'Penting']);

    $this->actingAs($other)
        ->patchJson(route('app.whatsapp.labels.update', ['label' => $label->id]), [
            'name' => 'Diambil',
            'color' => 'red',
        ])
        ->assertNotFound();

    $this->actingAs($other)
        ->deleteJson(route('app.whatsapp.labels.destroy', ['label' => $label->id]))
        ->assertNotFound();

    $this->actingAs($other)
        ->get(route('app.whatsapp'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('labels', 0));

    expect($label->refresh()->name)->toBe('Penting');
});

test('registering seeds the default labels for the new user', function () {
    config(['app.registration_enabled' => true]);

    $this->post(route('register.store'), [
        'name' => 'Dewi Lestari',
        'email' => 'dewi@example.com',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ])->assertRedirect(route('app.dashboard'));

    $user = User::query()->where('email', 'dewi@example.com')->sole();

    expect(WhatsAppLabel::query()->where('user_id', $user->id)->count())->toBe(3);
});
