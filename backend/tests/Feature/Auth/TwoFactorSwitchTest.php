<?php

use App\Core\Audit\AuditLog;
use App\Core\Identity\Models\PlatformAdmin;
use App\Core\Identity\Support\TwoFactorPolicy;
use App\Modules\Billing\Support\PlatformSettings;
use Inertia\Testing\AssertableInertia as Assert;

/*
| ADR-023: the Super Admin decides whether two-factor is mandatory, platform-wide. The suite's env
| enforces it (phpunit.xml), so these tests also prove a saved switch beats the env.
*/

function securedAdmin(): PlatformAdmin
{
    $admin = PlatformAdmin::factory()->create();
    test()->enableTwoFactor($admin);

    return $admin;
}

it('follows the env until a Super Admin saves the switches', function () {
    expect(TwoFactorPolicy::salonRoles())->toBe(['owner', 'general_manager'])
        ->and(TwoFactorPolicy::platformRequired())->toBeTrue();

    config(['smartbarber.two_factor_required_roles' => [], 'smartbarber.platform_two_factor_required' => false]);
    expect(TwoFactorPolicy::salonRequired())->toBeFalse()->and(TwoFactorPolicy::platformRequired())->toBeFalse();
});

it('shows the switches on the settings page', function () {
    $this->actingAs(securedAdmin(), 'platform')->get($this->adminUrl('/settings'))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('Platform/Settings')
            ->where('security.require_two_factor_salon', true)->where('security.require_two_factor_platform', true));
});

it('turns the requirement off for salons and the console, and logs it', function () {
    $admin = securedAdmin();
    $this->actingAs($admin, 'platform')
        ->putJson($this->adminUrl('/settings/security'), ['require_two_factor_salon' => false, 'require_two_factor_platform' => false])
        ->assertOk()->assertJsonPath('data.require_two_factor_salon', false)->assertJsonPath('data.require_two_factor_platform', false);

    $entry = AuditLog::query()->where('event', 'platform.security_updated')->sole();
    expect($entry->old_values)->toBe(['require_two_factor_salon' => true, 'require_two_factor_platform' => true])
        ->and($entry->new_values)->toBe(['require_two_factor_salon' => false, 'require_two_factor_platform' => false])
        ->and($entry->actor_id)->toBe($admin->id);

    // An owner without 2FA now gets straight into the dashboard.
    ['salon' => $salon, 'owner' => $owner] = $this->makeSalon();
    $this->actingAs($owner, 'web')->get($this->salonUrl($salon))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Dashboard'));

    // And a Super Admin without 2FA gets into the console.
    $this->actingAs(PlatformAdmin::factory()->create(), 'platform')->get($this->adminUrl('/'))->assertOk();
});

it('forces enrolment when the switch is on, even if the env says optional', function () {
    config(['smartbarber.two_factor_required_roles' => [], 'smartbarber.platform_two_factor_required' => false]);
    PlatformSettings::set(TwoFactorPolicy::SALON, true);
    PlatformSettings::set(TwoFactorPolicy::PLATFORM, true);

    ['salon' => $salon, 'owner' => $owner] = $this->makeSalon();
    $this->actingAs($owner, 'web')->get($this->salonUrl($salon))->assertRedirect($this->salonUrl($salon, '/two-factor/setup'));

    $barber = $this->memberOf($salon);
    expect($barber->requiresTwoFactor())->toBeFalse();

    $this->actingAs(PlatformAdmin::factory()->create(), 'platform')->get($this->adminUrl('/'))->assertRedirect($this->adminUrl('/two-factor/setup'));
});

it('validates the switches', function () {
    $this->actingAs(securedAdmin(), 'platform')->putJson($this->adminUrl('/settings/security'), ['require_two_factor_salon' => 'maybe'])
        ->assertUnprocessable();
});

it('keeps the switches out of reach of anyone but a Super Admin', function () {
    ['salon' => $salon, 'owner' => $owner] = $this->makeSalon();
    $this->enableTwoFactor($owner);
    $body = ['require_two_factor_salon' => false, 'require_two_factor_platform' => false];

    $this->putJson($this->adminUrl('/settings/security'), $body)->assertUnauthorized();
    $this->actingAs($owner, 'web')->putJson($this->adminUrl('/settings/security'), $body)->assertUnauthorized();
    // The salon host has no such route.
    $this->actingAs($owner, 'web')->putJson($this->salonUrl($salon, '/settings/security'), $body)->assertNotFound();

    expect(TwoFactorPolicy::salonRequired())->toBeTrue();
});

it('lets an owner turn their own 2FA off when nothing requires it', function () {
    PlatformSettings::set(TwoFactorPolicy::SALON, false);
    ['salon' => $salon, 'owner' => $owner] = $this->makeSalon();
    $secret = $this->enableTwoFactor($owner);
    $this->actingAs($owner, 'web');

    $this->get($this->salonUrl($salon, '/two-factor/setup'))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('Auth/TwoFactorSetup')->where('enabled', true)->where('required', false)->missing('secret'));

    $this->delete($this->salonUrl($salon, '/two-factor'), ['password' => 'wrong-password', 'code' => $this->totp($secret)])->assertSessionHasErrors('password');
    $this->delete($this->salonUrl($salon, '/two-factor'), ['password' => 'Password123!', 'code' => '000000'])->assertSessionHasErrors('code');
    expect($owner->fresh()->hasTwoFactorEnabled())->toBeTrue();

    $this->delete($this->salonUrl($salon, '/two-factor'), ['password' => 'Password123!', 'code' => $this->totp($secret)])->assertRedirect();
    expect($owner->fresh()->hasTwoFactorEnabled())->toBeFalse()
        ->and(AuditLog::query()->where('event', 'auth.two_factor_disabled')->where('actor_id', $owner->id)->exists())->toBeTrue();
});

it('does not let a user turn 2FA off while the platform requires it', function () {
    ['salon' => $salon, 'owner' => $owner] = $this->makeSalon();
    $secret = $this->enableTwoFactor($owner);
    $this->actingAs($owner, 'web');

    $this->get($this->salonUrl($salon, '/two-factor/setup'))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->where('enabled', true)->where('required', true));
    $this->delete($this->salonUrl($salon, '/two-factor'), ['password' => 'Password123!', 'code' => $this->totp($secret)])->assertSessionHasErrors('code');
    expect($owner->fresh()->hasTwoFactorEnabled())->toBeTrue();
});

it('lets a Super Admin turn their own 2FA off once the console switch is off', function () {
    PlatformSettings::set(TwoFactorPolicy::PLATFORM, false);
    $admin = PlatformAdmin::factory()->create();
    $secret = $this->enableTwoFactor($admin);

    $this->actingAs($admin, 'platform')->get($this->adminUrl('/two-factor/setup'))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('Platform/Auth/TwoFactorSetup')->where('enabled', true)->where('required', false));
    $this->delete($this->adminUrl('/two-factor'), ['password' => 'Password123!', 'code' => $this->totp($secret)])->assertRedirect();
    expect($admin->fresh()->hasTwoFactorEnabled())->toBeFalse();
});

it('locks out guessing after five wrong tries', function () {
    PlatformSettings::set(TwoFactorPolicy::SALON, false);
    ['salon' => $salon, 'owner' => $owner] = $this->makeSalon();
    $secret = $this->enableTwoFactor($owner);
    $this->actingAs($owner, 'web');

    foreach (range(1, 5) as $_) {
        $this->delete($this->salonUrl($salon, '/two-factor'), ['password' => 'Password123!', 'code' => '000000']);
    }
    $this->delete($this->salonUrl($salon, '/two-factor'), ['password' => 'Password123!', 'code' => $this->totp($secret)])->assertSessionHasErrors('code');
    expect($owner->fresh()->hasTwoFactorEnabled())->toBeTrue();
});
