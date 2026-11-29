<?php

use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use Inertia\Testing\AssertableInertia as Assert;

test('renders the login page at the root url', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
});

test('renders the register page', function () {
    config(['app.registration_enabled' => true]);

    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Auth/Register'));
});

test('exposes the registration shortcut on the login page when enabled', function () {
    config(['app.registration_enabled' => true]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')
            ->where('registrationEnabled', true));
});

test('renders the forgot password page', function () {
    $this->get(route('forgot-password'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Auth/ForgotPassword'));
});

test('renders the dashboard page', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('app.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Dashboard/Index'));
});

test('renders the whatsapp page', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('app.whatsapp'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('WhatsApp/Index')->where('device', null)->where('chat', null)->has('devices', 0));
});

test('renders the whatsapp page with its devices', function () {
    $this->actingAs(User::factory()->create());

    $device = WhatsAppDevice::factory()->create(['name' => 'Pribadi']);
    WhatsAppChat::factory()->count(2)->for($device, 'device')->create(['unread_count' => 3]);

    $this->get(route('app.whatsapp'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('WhatsApp/Index')
            ->has('devices', 1)
            ->where('devices.0.gowa_device_id', $device->gowa_device_id)
            ->where('devices.0.name', 'Pribadi')
            ->where('devices.0.status', 'connected')
            ->where('devices.0.chats_count', 2)
            ->where('devices.0.unread_count', 6));
});

test('renders the whatsapp device page', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('app.whatsapp.device', ['device' => 'pribadi']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('WhatsApp/Index')->where('device', 'pribadi')->where('chat', null));
});

test('renders the whatsapp chat page', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('app.whatsapp.chat', ['device' => 'pribadi', 'chat' => 'dewi-lestari']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('WhatsApp/Index')->where('device', 'pribadi')->where('chat', 'dewi-lestari'));
});
