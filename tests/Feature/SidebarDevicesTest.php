<?php

use App\Models\User;
use App\Models\WhatsAppDevice;
use Inertia\Testing\AssertableInertia as Assert;

test('shares the signed-in user devices with the sidebar', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $device = WhatsAppDevice::factory()->for($user)->create(['name' => 'Kantor']);
    WhatsAppDevice::factory()->for(User::factory())->create(['name' => 'Orang lain']);

    $this->get(route('app.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('sidebarDevices', 1)
            ->where('sidebarDevices.0.gowa_device_id', $device->gowa_device_id)
            ->where('sidebarDevices.0.name', 'Kantor')
            ->where('sidebarDevices.0.is_connected', true));
});
