<?php

use App\Core\Identity\Models\PlatformAdmin;
use Inertia\Testing\AssertableInertia as Assert;

// The app default: two-factor is optional (the rest of the suite runs with enforcement on).
beforeEach(function () {
    config(['smartbarber.two_factor_required_roles' => [], 'smartbarber.platform_two_factor_required' => false]);
});

it('lets an owner into the dashboard without setting up 2FA', function () {
    ['salon' => $salon, 'owner' => $owner] = $this->makeSalon();

    $this->post($this->salonUrl($salon, '/login'), ['email' => $owner->email, 'password' => 'Password123!'])->assertRedirect('/');
    $this->get($this->salonUrl($salon))->assertOk()->assertInertia(fn (Assert $page) => $page->component('Dashboard'));
});

it('still lets an owner turn 2FA on, and then asks for the code at sign-in', function () {
    ['salon' => $salon, 'owner' => $owner] = $this->makeSalon();
    $this->actingAs($owner, 'web');

    $this->get($this->salonUrl($salon, '/two-factor/setup'))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/TwoFactorSetup')->where('required', false));
    $this->post($this->salonUrl($salon, '/two-factor/setup'), ['code' => $this->totp($owner->fresh()->two_factor_secret)])->assertOk();
    expect($owner->fresh()->hasTwoFactorEnabled())->toBeTrue();

    auth('web')->logout();
    $this->post($this->salonUrl($salon, '/login'), ['email' => $owner->email, 'password' => 'Password123!'])
        ->assertRedirect($this->salonUrl($salon, '/two-factor/challenge'));
});

it('lets an owner sign in to the staff app without 2FA', function () {
    ['owner' => $owner] = $this->makeSalon();

    $this->postJson('/api/v1/staff/auth/login', ['email' => $owner->email, 'password' => 'Password123!'])
        ->assertOk()->assertJsonStructure(['data' => ['tokens' => ['access_token']]]);
});

it('lets a Super Admin into the console without 2FA', function () {
    $admin = PlatformAdmin::factory()->create();

    $this->post($this->adminUrl('/login'), ['email' => $admin->email, 'password' => 'Password123!'])->assertRedirect('/');
    $this->get($this->adminUrl('/'))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Platform/Overview'));
});

it('enforces 2FA again when the setting lists the role', function () {
    config(['smartbarber.two_factor_required_roles' => ['owner']]);
    ['salon' => $salon, 'owner' => $owner] = $this->makeSalon();

    $this->actingAs($owner, 'web')->get($this->salonUrl($salon))->assertRedirect($this->salonUrl($salon, '/two-factor/setup'));
});
