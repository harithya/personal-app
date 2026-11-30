<?php

use App\Models\User;
use App\Models\WhatsAppMessageTemplate;
use Database\Seeders\WhatsAppMessageTemplateSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('creates a template and normalizes the shortcut', function () {
    $this->postJson(route('app.templates.store'), [
        'name' => 'Salam pagi',
        'shortcut' => '/Pagi',
        'body' => 'Selamat pagi {{nama}}!',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Salam pagi')
        ->assertJsonPath('data.shortcut', 'pagi')
        ->assertJsonPath('data.body', 'Selamat pagi {{nama}}!');

    $this->assertDatabaseHas('whatsapp_message_templates', ['shortcut' => 'pagi']);
});

test('rejects a duplicate shortcut for the same user', function () {
    WhatsAppMessageTemplate::factory()->create(['shortcut' => 'salam']);

    $this->postJson(route('app.templates.store'), [
        'name' => 'Salam lain',
        'shortcut' => 'salam',
        'body' => 'Halo',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('shortcut');
});

test('allows the same shortcut for a different user', function () {
    WhatsAppMessageTemplate::factory()->for(User::factory())->create(['shortcut' => 'salam']);

    $this->postJson(route('app.templates.store'), [
        'name' => 'Salam',
        'shortcut' => 'salam',
        'body' => 'Halo',
    ])->assertCreated();
});

test('rejects shortcuts with spaces or symbols', function () {
    $this->postJson(route('app.templates.store'), [
        'name' => 'Salam',
        'shortcut' => 'salam pagi',
        'body' => 'Halo',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('shortcut');
});

test('updates and deletes a template', function () {
    $template = WhatsAppMessageTemplate::factory()->create(['shortcut' => 'lama']);

    $this->patchJson(route('app.templates.update', ['template' => $template->id]), [
        'name' => 'Baru',
        'shortcut' => 'baru',
        'body' => 'Isi baru',
    ])
        ->assertOk()
        ->assertJsonPath('data.shortcut', 'baru')
        ->assertJsonPath('data.body', 'Isi baru');

    $this->deleteJson(route('app.templates.destroy', ['template' => $template->id]))
        ->assertNoContent();

    $this->assertDatabaseMissing('whatsapp_message_templates', ['id' => $template->id]);
});

test('cannot update or delete another user template', function () {
    $template = WhatsAppMessageTemplate::factory()->for(User::factory())->create();

    $this->patchJson(route('app.templates.update', ['template' => $template->id]), [
        'name' => 'Curang',
        'shortcut' => 'curang',
        'body' => 'Isi',
    ])->assertNotFound();

    $this->deleteJson(route('app.templates.destroy', ['template' => $template->id]))
        ->assertNotFound();
});

test('bulk deletes only the current user templates', function () {
    $first = WhatsAppMessageTemplate::factory()->create();
    $second = WhatsAppMessageTemplate::factory()->create();
    $other = WhatsAppMessageTemplate::factory()->for(User::factory())->create();

    $this->deleteJson(route('app.templates.bulk-destroy'), [
        'ids' => [$first->id, $second->id, $other->id],
    ])->assertNoContent();

    $this->assertDatabaseMissing('whatsapp_message_templates', ['id' => $first->id]);
    $this->assertDatabaseMissing('whatsapp_message_templates', ['id' => $second->id]);
    $this->assertDatabaseHas('whatsapp_message_templates', ['id' => $other->id]);
});

test('requires at least one id to bulk delete templates', function () {
    $this->deleteJson(route('app.templates.bulk-destroy'), ['ids' => []])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ids');
});

test('shares templates with the master data page and the chat page', function () {
    $template = WhatsAppMessageTemplate::factory()->create(['shortcut' => 'salam']);
    WhatsAppMessageTemplate::factory()->for(User::factory())->create(['shortcut' => 'oranglain']);

    $this->get(route('app.templates'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Templates/Index')
            ->has('templates.data', 1)
            ->where('templates.data.0.shortcut', 'salam')
            ->where('templates.total', 1)
            ->where('filters.search', null));

    $this->get(route('app.whatsapp'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('templates', 1)
            ->where('templates.0.id', $template->id));
});

test('hides inactive templates from the chat page but keeps them in master data', function () {
    $active = WhatsAppMessageTemplate::factory()->create(['shortcut' => 'aktif']);
    $inactive = WhatsAppMessageTemplate::factory()->create(['shortcut' => 'nonaktif', 'is_active' => false]);

    $this->get(route('app.whatsapp'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('templates', 1)
            ->where('templates.0.id', $active->id));

    $this->get(route('app.templates'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('templates.data', 2)
            ->where('templates.total', 2));
});

test('toggles the template status through the update endpoint', function () {
    $template = WhatsAppMessageTemplate::factory()->create(['is_active' => true]);

    $this->patchJson(route('app.templates.update', ['template' => $template->id]), [
        'name' => $template->name,
        'shortcut' => $template->shortcut,
        'body' => $template->body,
        'is_active' => false,
    ])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->assertDatabaseHas('whatsapp_message_templates', [
        'id' => $template->id,
        'is_active' => false,
    ]);
});

test('searches templates by name, shortcut, or body', function () {
    WhatsAppMessageTemplate::factory()->create(['name' => 'Promo akhir bulan', 'shortcut' => 'promo', 'body' => 'Diskon spesial']);
    WhatsAppMessageTemplate::factory()->create(['name' => 'Salam', 'shortcut' => 'salam', 'body' => 'Halo semua']);

    $this->get(route('app.templates', ['search' => 'promo']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('templates.data', 1)
            ->where('templates.data.0.shortcut', 'promo')
            ->where('filters.search', 'promo'));

    $this->get(route('app.templates', ['search' => 'semua']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('templates.data', 1)
            ->where('templates.data.0.shortcut', 'salam'));
});

test('paginates templates ten per page', function () {
    WhatsAppMessageTemplate::factory()->count(12)->create();

    $this->get(route('app.templates'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('templates.data', 10)
            ->where('templates.total', 12)
            ->where('templates.last_page', 2));

    $this->get(route('app.templates', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('templates.data', 2)
            ->where('templates.current_page', 2));

    $this->get(route('app.templates', ['per_page' => 25]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('templates.data', 12)
            ->where('templates.per_page', 25));
});

test('seeds the default templates without duplicating them', function () {
    $this->seed(WhatsAppMessageTemplateSeeder::class);
    $this->seed(WhatsAppMessageTemplateSeeder::class);

    expect(WhatsAppMessageTemplate::query()->pluck('shortcut')->sort()->values()->all())
        ->toBe(['followup', 'makasih', 'salam']);
});
