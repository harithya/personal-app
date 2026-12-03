<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected from the settings page', function () {
    $this->get(route('app.settings'))->assertRedirect(route('login'));
    $this->get(route('app.settings.quick-replies'))->assertRedirect(route('login'));
    $this->get(route('app.settings.appearance'))->assertRedirect(route('login'));
    $this->get(route('app.settings.notifications'))->assertRedirect(route('login'));
    $this->get(route('app.settings.profile'))->assertRedirect(route('login'));
    $this->get(route('app.settings.password'))->assertRedirect(route('login'));
});

test('renders the empty settings page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('app.settings'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Settings/Overview'));
});

test('renders the appearance settings page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('app.settings.appearance'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Settings/Appearance'));
});

test('renders the notifications settings page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('app.settings.notifications'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Settings/Notifications'));
});

test('renders quick replies inside the settings page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('app.settings.quick-replies'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Templates/Index')
            ->has('templates')
            ->where('filters.search', null));
});
