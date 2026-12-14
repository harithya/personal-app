<?php

use App\Enums\WhatsAppDeviceStatus;
use App\Models\Contact;
use App\Models\ContactOrganization;
use App\Models\ContactStatus;
use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('contacts index seeds default statuses and resolves matching whatsapp chat url', function () {
    $user = User::factory()->create();
    $device = WhatsAppDevice::factory()->create([
        'user_id' => $user->id,
        'gowa_device_id' => 'dev-1',
        'status' => WhatsAppDeviceStatus::Connected,
    ]);
    $chat = WhatsAppChat::factory()->create([
        'whatsapp_device_id' => $device->id,
        'jid' => '6289533445566@s.whatsapp.net',
        'name' => 'WA Default Name',
        'is_group' => false,
        'last_message_at' => now(),
    ]);

    $this->actingAs($user)
        ->postJson('/app/contacts', [
            'name' => 'Budi Santoso',
            'phone' => '0895-3344-5566',
        ])
        ->assertCreated()
        ->assertJsonPath('contact.phone_normalized', '6289533445566')
        ->assertJsonPath('contact.chat_url', route('app.whatsapp.chat', [
            'device' => $device->gowa_device_id,
            'chat' => $chat->jid,
        ]));

    $this->actingAs($user)
        ->get('/app/contacts')
        ->assertOk();

    expect(ContactStatus::query()->where('user_id', $user->id)->count())->toBe(5);
});

test('contacts support update, delete, bulk delete, statuses, and organizations', function () {
    $user = User::factory()->create();

    $statusResponse = $this->actingAs($user)
        ->postJson('/app/contacts/statuses', [
            'name' => 'Partner',
            'color' => 'purple',
        ])
        ->assertCreated();
    $statusId = $statusResponse->json('status.id');

    $hexStatus = $this->actingAs($user)
        ->postJson('/app/contacts/statuses', [
            'name' => 'Enterprise',
            'color' => '#10B981',
        ])
        ->assertCreated()
        ->assertJsonPath('status.hex', '#10b981');

    $this->actingAs($user)
        ->patchJson('/app/contacts/statuses/'.$hexStatus->json('status.id'), [
            'name' => 'Enterprise Plus',
            'color' => 'red',
        ])
        ->assertOk()
        ->assertJsonPath('status.hex', '#ef4444');

    $this->actingAs($user)
        ->postJson('/app/contacts/statuses', [
            'name' => 'Invalid Color',
            'color' => 'not-a-color',
        ])
        ->assertUnprocessable();

    $orgResponse = $this->actingAs($user)
        ->postJson('/app/contacts/organizations', [
            'name' => 'PT Maju Jaya',
        ])
        ->assertCreated();
    $orgId = $orgResponse->json('organization.id');

    $c1 = $this->actingAs($user)->postJson('/app/contacts', [
        'name' => 'Kontak Satu',
        'phone' => '+62 812-0000-0001',
        'contact_status_id' => $statusId,
        'contact_organization_id' => $orgId,
    ])->assertCreated()->json('contact.id');

    $c2 = $this->actingAs($user)->postJson('/app/contacts', [
        'name' => 'Kontak Dua',
        'phone' => '081200000002',
    ])->assertCreated()->json('contact.id');

    $this->actingAs($user)
        ->patchJson("/app/contacts/{$c1}", [
            'name' => 'Kontak Satu Updated',
            'phone' => '081200000001',
        ])
        ->assertOk()
        ->assertJsonPath('contact.name', 'Kontak Satu Updated');

    $this->actingAs($user)
        ->postJson('/app/contacts/bulk-delete', ['ids' => [$c1, $c2]])
        ->assertNoContent();

    expect(Contact::query()->where('user_id', $user->id)->count())->toBe(0);
    expect(ContactOrganization::query()->where('user_id', $user->id)->count())->toBe(1);
});

test('whatsapp device sync overrides chat name and avatar_url from matching contact', function () {
    $user = User::factory()->create();
    $device = WhatsAppDevice::factory()->create([
        'user_id' => $user->id,
        'gowa_device_id' => 'dev-sync',
        'status' => WhatsAppDeviceStatus::Connected,
    ]);

    WhatsAppChat::factory()->create([
        'whatsapp_device_id' => $device->id,
        'jid' => '6281111111111@s.whatsapp.net',
        'name' => 'WA Name 1',
        'is_group' => false,
    ]);

    WhatsAppChat::factory()->create([
        'whatsapp_device_id' => $device->id,
        'jid' => '6282222222222@s.whatsapp.net',
        'name' => 'WA Name 2',
        'is_group' => false,
    ]);

    WhatsAppChat::factory()->create([
        'whatsapp_device_id' => $device->id,
        'jid' => '6283333333333@s.whatsapp.net',
        'name' => 'WA Name 3',
        'is_group' => false,
    ]);

    Contact::query()->create([
        'user_id' => $user->id,
        'name' => 'Kontak Tanpa Foto',
        'phone' => '081111111111',
        'phone_normalized' => '6281111111111',
        'avatar_url' => null,
    ]);

    Contact::query()->create([
        'user_id' => $user->id,
        'name' => 'Kontak Dengan Foto',
        'phone' => '082222222222',
        'phone_normalized' => '6282222222222',
        'avatar_url' => 'contacts/avatar-test.webp',
    ]);

    $response = $this->actingAs($user)
        ->getJson("/app/whatsapp/{$device->gowa_device_id}/sync")
        ->assertOk();

    $chats = collect($response->json('chats'))->keyBy('jid');

    expect($chats['6281111111111@s.whatsapp.net']['name'])->toBe('Kontak Tanpa Foto');
    expect($chats['6281111111111@s.whatsapp.net']['avatar_url'])->toBeNull();

    expect($chats['6282222222222@s.whatsapp.net']['name'])->toBe('Kontak Dengan Foto');
    expect($chats['6282222222222@s.whatsapp.net']['avatar_url'])->not->toBeNull();

    expect($chats['6283333333333@s.whatsapp.net']['name'])->toBe('WA Name 3');
    expect($chats['6283333333333@s.whatsapp.net']['avatar_url'])->toBeNull();
});
