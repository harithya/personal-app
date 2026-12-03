<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected from the settings pages', function () {
    $this->get(route('app.settings.profile'))->assertRedirect(route('login'));
    $this->get(route('app.settings.password'))->assertRedirect(route('login'));
});

test('renders the profile settings page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('app.settings.profile'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Settings/Profile')
            ->where('auth.user.name', $user->name));
});

test('updates the profile name and email', function () {
    $user = User::factory()->create([
        'name' => 'Nama Lama',
        'email' => 'lama@example.com',
    ]);

    $this->actingAs($user)
        ->patch(route('app.settings.profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
        ])
        ->assertRedirect(route('app.settings.profile'))
        ->assertSessionHas('status', 'profile-updated');

    expect($user->refresh()->name)->toBe('Nama Baru')
        ->and($user->email)->toBe('baru@example.com');
});

test('keeps the current email when saving an unchanged profile', function () {
    $user = User::factory()->create(['email' => 'tetap@example.com']);

    $this->actingAs($user)
        ->patch(route('app.settings.profile.update'), [
            'name' => $user->name,
            'email' => 'tetap@example.com',
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->email)->toBe('tetap@example.com');
});

test('rejects an email that belongs to another user', function () {
    User::factory()->create(['email' => 'dimiliki@example.com']);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('app.settings.profile.update'), [
            'name' => $user->name,
            'email' => 'dimiliki@example.com',
        ])
        ->assertSessionHasErrors('email');

    expect($user->refresh()->email)->not->toBe('dimiliki@example.com');
});

test('requires a valid name and email', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('app.settings.profile.update'), [
            'name' => '',
            'email' => 'bukan-email',
        ])
        ->assertSessionHasErrors(['name', 'email']);
});
