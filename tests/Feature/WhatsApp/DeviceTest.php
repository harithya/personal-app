<?php

use App\Enums\WhatsAppDeviceStatus;
use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->actingAs(User::factory()->create());

    config(['whatsapp.base_url' => 'http://gowa.test']);
});

test('lists devices with chat counts', function () {
    $device = WhatsAppDevice::factory()->create(['name' => 'Pribadi']);
    WhatsAppChat::factory()->count(2)->for($device, 'device')->create(['unread_count' => 4]);

    $this->getJson(route('app.whatsapp.devices.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.gowa_device_id', $device->gowa_device_id)
        ->assertJsonPath('data.0.chats_count', 2)
        ->assertJsonPath('data.0.unread_count', 8);
});

test('creates a device slot on gowa and stores it', function () {
    Http::fake([
        'http://gowa.test/devices' => Http::response([
            'code' => 'SUCCESS',
            'message' => 'Device added',
            'results' => ['device_id' => 'pribadi'],
        ]),
    ]);

    $response = $this->postJson(route('app.whatsapp.devices.store'), ['name' => 'Pribadi']);

    $response->assertCreated()
        ->assertJsonPath('device.name', 'Pribadi')
        ->assertJsonPath('device.status', 'disconnected');

    $device = WhatsAppDevice::sole();

    expect($device->name)->toBe('Pribadi')
        ->and($device->status)->toBe(WhatsAppDeviceStatus::Disconnected);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'http://gowa.test/devices'
        && $request['device_id'] === $device->gowa_device_id);
});

test('creates a device with the webhook endpoint registered on gowa', function () {
    config([
        'whatsapp.webhook_url' => 'http://app.test/webhooks/gowa',
        'whatsapp.webhook_secret' => 'secret',
        'whatsapp.webhook_events' => 'message,message.ack',
    ]);

    Http::fake([
        'http://gowa.test/devices' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['device_id' => 'pribadi'],
        ]),
    ]);

    $this->postJson(route('app.whatsapp.devices.store'), ['name' => 'Pribadi'])
        ->assertCreated();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'http://gowa.test/devices'
        && $request['webhook_url'] === 'http://app.test/webhooks/gowa'
        && $request['webhook_secret'] === 'secret'
        && $request['webhook_events'] === 'message,message.ack');
});

test('syncs the webhook endpoint for existing devices', function () {
    config([
        'whatsapp.webhook_url' => 'http://app.test/webhooks/gowa',
        'whatsapp.webhook_secret' => 'secret',
    ]);

    $device = WhatsAppDevice::factory()->create(['gowa_device_id' => 'pribadi']);

    Http::fake([
        'http://gowa.test/devices/pribadi/webhook' => Http::response(['code' => 'SUCCESS']),
    ]);

    $this->artisan('whatsapp:webhook')
        ->expectsOutputToContain('Webhook tersimpan: '.$device->name)
        ->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH'
        && $request->url() === 'http://gowa.test/devices/pribadi/webhook'
        && $request['webhook_url'] === 'http://app.test/webhooks/gowa'
        && $request['webhook_secret'] === 'secret');
});

test('refuses to sync the webhook endpoint without a configured url', function () {
    config(['whatsapp.webhook_url' => null]);

    Http::fake();

    $this->artisan('whatsapp:webhook')
        ->expectsOutput('GOWA_WEBHOOK_URL belum diisi.')
        ->assertFailed();

    Http::assertNothingSent();
});

test('requires a device name', function () {
    Http::fake();

    $this->postJson(route('app.whatsapp.devices.store'), ['name' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    Http::assertNothingSent();
});

test('returns a qr data url for pairing', function () {
    $device = WhatsAppDevice::factory()->disconnected()->create();

    Http::fake([
        'http://gowa.test/app/login' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['qr_link' => 'http://gowa.test/statics/qr.png', 'qr_duration' => 40],
        ]),
        'http://gowa.test/statics/qr.png' => Http::response('fake-png', 200, ['Content-Type' => 'image/png']),
    ]);

    $response = $this->postJson(route('app.whatsapp.devices.qr', $device));

    $response->assertOk()
        ->assertJsonPath('expires_in', 40)
        ->assertJsonPath('qr_data_url', 'data:image/png;base64,'.base64_encode('fake-png'));

    expect($device->refresh()->status)->toBe(WhatsAppDeviceStatus::Pairing);
});

test('requests a pairing code', function () {
    $device = WhatsAppDevice::factory()->disconnected()->create();

    Http::fake([
        'http://gowa.test/app/login-with-code*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['pair_code' => 'ABCD-1234'],
        ]),
    ]);

    $this->postJson(route('app.whatsapp.devices.pair', $device), ['phone' => '628123456789'])
        ->assertOk()
        ->assertJsonPath('pair_code', 'ABCD-1234');

    expect($device->refresh()->status)->toBe(WhatsAppDeviceStatus::Pairing);
});

test('rejects an invalid phone number for pairing', function () {
    $device = WhatsAppDevice::factory()->disconnected()->create();

    Http::fake();

    $this->postJson(route('app.whatsapp.devices.pair', $device), ['phone' => '62 812-3456'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('phone');

    Http::assertNothingSent();
});

test('marks the device connected once gowa reports a jid', function () {
    $device = WhatsAppDevice::factory()->pairing()->create();

    Http::fake([
        'http://gowa.test/app/status' => Http::response([
            'code' => 'SUCCESS',
            'results' => [
                'is_connected' => true,
                'is_logged_in' => true,
                'device_id' => $device->gowa_device_id,
                'jid' => '628123456789@s.whatsapp.net',
            ],
        ]),
    ]);

    $this->getJson(route('app.whatsapp.devices.status', $device))
        ->assertOk()
        ->assertJsonPath('device.status', 'connected')
        ->assertJsonPath('device.phone_number', '628123456789');

    expect($device->refresh()->status)->toBe(WhatsAppDeviceStatus::Connected);
});

test('strips multi-device suffix from jid when refreshing phone number', function () {
    $device = WhatsAppDevice::factory()->pairing()->create();

    Http::fake([
        'http://gowa.test/app/status' => Http::response([
            'code' => 'SUCCESS',
            'results' => [
                'is_connected' => true,
                'is_logged_in' => true,
                'device_id' => $device->gowa_device_id,
                'jid' => '628123456789:12@s.whatsapp.net',
            ],
        ]),
    ]);

    $this->getJson(route('app.whatsapp.devices.status', $device))
        ->assertOk()
        ->assertJsonPath('device.phone_number', '628123456789');

    expect($device->refresh()->phone_number)->toBe('628123456789');
});

test('logs out a device and keeps the slot', function () {
    $device = WhatsAppDevice::factory()->create();

    Http::fake([
        'http://gowa.test/app/logout' => Http::response(['code' => 'SUCCESS']),
    ]);

    $this->postJson(route('app.whatsapp.devices.logout', $device))
        ->assertOk()
        ->assertJsonPath('device.status', 'disconnected');

    expect(WhatsAppDevice::whereKey($device->id)->exists())->toBeTrue()
        ->and($device->refresh()->status)->toBe(WhatsAppDeviceStatus::Disconnected);
});

test('deletes the device slot on gowa and in the database', function () {
    $device = WhatsAppDevice::factory()->create();
    WhatsAppChat::factory()->for($device, 'device')->create();

    Http::fake([
        'http://gowa.test/devices/*' => Http::response(['code' => 'SUCCESS']),
    ]);

    $this->deleteJson(route('app.whatsapp.devices.destroy', $device))->assertNoContent();

    expect(WhatsAppDevice::count())->toBe(0)
        ->and(WhatsAppChat::count())->toBe(0);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE'
        && $request->url() === 'http://gowa.test/devices/'.$device->gowa_device_id);
});

test('updates the device label', function () {
    $device = WhatsAppDevice::factory()->create(['name' => 'Lama']);

    $this->patchJson(route('app.whatsapp.devices.update', $device), ['name' => 'Pribadi'])
        ->assertOk()
        ->assertJsonPath('device.name', 'Pribadi');

    expect($device->refresh()->name)->toBe('Pribadi');
});

test('requires a device label when updating', function () {
    $device = WhatsAppDevice::factory()->create(['name' => 'Lama']);

    $this->patchJson(route('app.whatsapp.devices.update', $device), ['name' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    expect($device->refresh()->name)->toBe('Lama');
});

test('returns a service unavailable response when gowa is down', function () {
    $device = WhatsAppDevice::factory()->disconnected()->create();

    Http::fake(fn () => throw new ConnectionException('Connection timed out'));

    $this->postJson(route('app.whatsapp.devices.qr', $device))
        ->assertStatus(503)
        ->assertJsonStructure(['message']);
});
