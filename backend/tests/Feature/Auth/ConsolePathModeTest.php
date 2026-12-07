<?php

use App\Core\Identity\Models\PlatformAdmin;
use App\Core\Platform\Support\Console;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;

/**
 * ADR-022: on a demo served at barbers.{domain}, the Super Admin console runs at /admin on that
 * host (no DNS record of its own) and the salon dashboard keeps working beside it.
 */
function bootConsolePathMode(): void
{
    config(['app.url' => 'http://barbers.'.config('smartbarber.domain')]);
    $router = app('router');
    $router->setRoutes(new RouteCollection);
    Route::middleware('web')->group(base_path('routes/web.php'));
    $router->getRoutes()->refreshNameLookups();
    $router->getRoutes()->refreshActionLookups();
}

function demoUrl(string $path = '/'): string
{
    return 'http://barbers.'.config('smartbarber.domain').$path;
}

it('decides where the console lives', function () {
    expect(Console::path())->toBeNull()->and(Console::url('/salons'))->toBe('/salons');

    config(['app.url' => 'http://barbers.'.config('smartbarber.domain')]);
    expect(Console::path())->toBe('admin')
        ->and(Console::host())->toBe('barbers.'.config('smartbarber.domain'))
        ->and(Console::url('/'))->toBe('/admin')
        ->and(Console::url('/login'))->toBe('/admin/login')
        ->and(Console::absoluteUrl('/'))->toBe('http://barbers.'.config('smartbarber.domain').'/admin');

    config(['app.url' => 'http://'.config('smartbarber.domain'), 'smartbarber.admin_path' => '/console/']);
    expect(Console::path())->toBe('console');
});

it('serves the console at /admin on the demo host, with sign-in and 2FA', function () {
    bootConsolePathMode();
    $admin = PlatformAdmin::factory()->create(['password' => 'Password123!']);

    $this->get(demoUrl('/admin'))->assertRedirect(demoUrl('/admin/login'));
    $this->get(demoUrl('/admin/login'))->assertOk()
        ->assertInertia(fn ($p) => $p->component('Platform/Auth/Login')->where('consoleBase', '/admin'));

    $this->post(demoUrl('/admin/login'), ['email' => $admin->email, 'password' => 'Password123!'])
        ->assertRedirect(demoUrl('/admin'));
    $this->get(demoUrl('/admin'))->assertRedirect(demoUrl('/admin/two-factor/setup'));

    $this->enableTwoFactor($admin->fresh());
    app('auth')->forgetGuards();
    $this->actingAs($admin->fresh(), 'platform')->get(demoUrl('/admin'))->assertOk()
        ->assertInertia(fn ($p) => $p->component('Platform/Overview')->where('consoleBase', '/admin'));
    $this->get(demoUrl('/admin/salons'))->assertOk()->assertInertia(fn ($p) => $p->component('Platform/Salons/Index'));
    $this->get(demoUrl('/admin/wallet'))->assertOk()->assertInertia(fn ($p) => $p->component('Platform/Wallet'));
});

it('keeps the salon dashboard on the same host', function () {
    $salon = $this->makeSalon('barbers')['salon'];
    bootConsolePathMode();

    $this->get(demoUrl('/login'))->assertOk()
        ->assertInertia(fn ($p) => $p->component('Auth/Login')->where('consoleBase', '')->where('salon.slug', $salon->slug));
    $this->get(demoUrl('/'))->assertRedirect(demoUrl('/login'));
});
