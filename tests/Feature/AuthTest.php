<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

test('a user can login with valid credentials', function () {
    $user = User::factory()->create([
        'email' => 'dewi@example.com',
        'password' => 'rahasia123',
    ]);

    $this->post(route('login.store'), [
        'email' => 'dewi@example.com',
        'password' => 'rahasia123',
    ])->assertRedirect(route('app.dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('a user cannot login with invalid credentials', function () {
    User::factory()->create(['email' => 'dewi@example.com']);

    $this->post(route('login.store'), [
        'email' => 'dewi@example.com',
        'password' => 'salah',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('login requires an email and password', function () {
    $this->post(route('login.store'), [])
        ->assertSessionHasErrors(['email', 'password']);

    $this->assertGuest();
});

test('a user can register a new account', function () {
    config(['app.registration_enabled' => true]);

    $this->post(route('register.store'), [
        'name' => 'Dewi Lestari',
        'email' => 'dewi@example.com',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ])->assertRedirect(route('app.dashboard'));

    $user = User::query()->where('email', 'dewi@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Dewi Lestari')
        ->and(Hash::check('rahasia123', $user->password))->toBeTrue();

    $this->assertAuthenticatedAs($user);
});

test('register requires a unique email', function () {
    config(['app.registration_enabled' => true]);

    User::factory()->create(['email' => 'dewi@example.com']);

    $this->post(route('register.store'), [
        'name' => 'Dewi Lestari',
        'email' => 'dewi@example.com',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ])->assertSessionHasErrors('email');

    expect(User::query()->count())->toBe(1);
});

test('register requires a confirmed password', function () {
    config(['app.registration_enabled' => true]);

    $this->post(route('register.store'), [
        'name' => 'Dewi Lestari',
        'email' => 'dewi@example.com',
        'password' => 'rahasia123',
        'password_confirmation' => 'beda123',
    ])->assertSessionHasErrors('password');

    expect(Auth::check())->toBeFalse();
});

test('a user can logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest();
});

test('registration is closed by default', function () {
    $this->get(route('register'))->assertNotFound();

    $this->post(route('register.store'), [
        'name' => 'Orang Asing',
        'email' => 'asing@example.com',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ])->assertNotFound();

    expect(User::query()->count())->toBe(0);
    $this->assertGuest();
});

test('login is locked after too many failed attempts', function () {
    User::factory()->create([
        'email' => 'dewi@example.com',
        'password' => 'rahasia123',
    ]);

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), [
            'email' => 'dewi@example.com',
            'password' => 'salah',
        ])->assertSessionHasErrors('email');
    }

    $this->post(route('login.store'), [
        'email' => 'dewi@example.com',
        'password' => 'rahasia123',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('a successful login resets the failed attempt counter', function () {
    $user = User::factory()->create([
        'email' => 'dewi@example.com',
        'password' => 'rahasia123',
    ]);

    foreach (range(1, 4) as $attempt) {
        $this->post(route('login.store'), [
            'email' => 'dewi@example.com',
            'password' => 'salah',
        ]);
    }

    $this->post(route('login.store'), [
        'email' => 'dewi@example.com',
        'password' => 'rahasia123',
    ])->assertRedirect(route('app.dashboard'));

    $this->assertAuthenticatedAs($user);
});
