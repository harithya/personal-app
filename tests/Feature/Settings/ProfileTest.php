<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected from the settings pages', function () {
    $this->get(route('settings.profile'))->assertRedirect(route('login'));
    $this->get(route('settings.password'))->assertRedirect(route('login'));
    $this->get(route('settings.appearance'))->assertRedirect(route('login'));
    $this->get(route('settings'))->assertRedirect(route('login'));
});

test('the settings root redirects to the appearance page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('settings'))
        ->assertRedirect(route('settings.appearance'));
});

test('renders the appearance settings page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('settings.appearance'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Settings/Index')
            ->where('tab', 'appearance'));
});

test('renders the profile settings page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('settings.profile'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Settings/Index')
            ->where('tab', 'profile')
            ->where('auth.user.name', $user->name));
});

test('renders the password settings page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('settings.password'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Settings/Index')
            ->where('tab', 'password'));
});

test('updates the profile name and email', function () {
    $user = User::factory()->create([
        'name' => 'Nama Lama',
        'email' => 'lama@example.com',
    ]);

    $this->actingAs($user)
        ->patch(route('settings.profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
        ])
        ->assertRedirect(route('settings.profile'))
        ->assertSessionHas('status', 'profile-updated');

    expect($user->refresh()->name)->toBe('Nama Baru')
        ->and($user->email)->toBe('baru@example.com');
});

test('keeps the current email when saving an unchanged profile', function () {
    $user = User::factory()->create(['email' => 'tetap@example.com']);

    $this->actingAs($user)
        ->patch(route('settings.profile.update'), [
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
        ->patch(route('settings.profile.update'), [
            'name' => $user->name,
            'email' => 'dimiliki@example.com',
        ])
        ->assertSessionHasErrors('email');

    expect($user->refresh()->email)->not->toBe('dimiliki@example.com');
});

test('requires a valid name and email', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('settings.profile.update'), [
            'name' => '',
            'email' => 'bukan-email',
        ])
        ->assertSessionHasErrors(['name', 'email']);
});
