<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('renders the password settings page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('app.settings.password'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Settings/Password'));
});

test('updates the password with the correct current password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('app.settings.password.update'), [
            'current_password' => 'password',
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])
        ->assertRedirect(route('app.settings.password'))
        ->assertSessionHas('status', 'password-updated');

    expect(Hash::check('kata-sandi-baru', $user->refresh()->password))->toBeTrue();
});

test('rejects an incorrect current password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('app.settings.password.update'), [
            'current_password' => 'salah',
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])
        ->assertSessionHasErrors('current_password');

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('rejects a password that is not confirmed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('app.settings.password.update'), [
            'current_password' => 'password',
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'beda',
        ])
        ->assertSessionHasErrors('password');

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('requires a current password', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('app.settings.password.update'), [
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])
        ->assertSessionHasErrors('current_password');
});
