<?php

use App\Core\Authorization\PermissionCatalog;
use App\Core\Features\Feature;
use Illuminate\Routing\Route as RouteDef;
use Illuminate\Support\Facades\Route;

/*
| Phase 15 audit (docs/audit/report.md, SEC-03): structural guarantees for every route, so a new route
| can't quietly skip authentication, the tenant, 2FA, read-only mode, rate limits or idempotency.
| The human-readable route × role matrix is docs/audit/route-matrix.md (php artisan audit:route-matrix).
*/
function mw(RouteDef $r): array
{
    return array_values(array_filter($r->gatherMiddleware(), 'is_string'));
}

function hasMw(RouteDef $r, string $prefix): bool
{
    foreach (mw($r) as $m) {
        if ($m === $prefix || str_starts_with($m, $prefix)) {
            return true;
        }
    }

    return false;
}

it('puts every console route behind the platform guard and 2FA', function () {
    $public = ['login', 'two-factor/challenge'];
    $enrolment = ['two-factor/setup', 'two-factor', 'logout', 'locale']; // 'two-factor' = DELETE, turn it off (ADR-023)
    $admin = config('smartbarber.admin_subdomain').'.'.config('smartbarber.domain');
    $n = 0;
    foreach (Route::getRoutes()->getRoutes() as $r) {
        if ($r->getDomain() !== $admin || in_array($r->uri(), $public, true)) {
            continue;
        }
        if (str_starts_with($r->uri(), 'horizon')) {
            expect(hasMw($r, 'Laravel\\Horizon\\Http\\Middleware\\Authenticate'))->toBeTrue('Horizon keeps its own gate (platform admin with 2FA)');

            continue;
        }
        $n++;
        expect(hasMw($r, 'auth:platform'))->toBeTrue("{$r->uri()} must require auth:platform");
        if (! in_array($r->uri(), $enrolment, true)) {
            expect(hasMw($r, 'two-factor.enrolled:platform'))->toBeTrue("{$r->uri()} must require platform 2FA");
        }
    }
    expect($n)->toBeGreaterThan(25);
});

it('puts every dashboard route behind sign-in, membership, read-only mode and 2FA', function () {
    $public = ['login', 'two-factor/challenge', 'forgot-password', 'reset-password', 'reset-password/{token}', 'locale', 'invitations/{token}', 'support-access/{token}'];
    $enrolment = ['two-factor/setup', 'two-factor', 'logout']; // 'two-factor' = DELETE, turn it off (ADR-023)
    $dash = '{salon_slug}.'.config('smartbarber.domain');
    $n = 0;
    foreach (Route::getRoutes()->getRoutes() as $r) {
        if ($r->getDomain() !== $dash || in_array($r->uri(), $public, true)) {
            continue;
        }
        $n++;
        foreach (['auth:web', 'tenant.member', 'tenant.writable', 'tenant.subdomain'] as $required) {
            expect(hasMw($r, $required))->toBeTrue("{$r->uri()} must use {$required}");
        }
        if (! in_array($r->uri(), $enrolment, true)) {
            expect(hasMw($r, 'two-factor.enrolled'))->toBeTrue("{$r->uri()} must require 2FA enrolment");
        }
    }
    expect($n)->toBeGreaterThan(180);
});

it('binds the staff API to a staff token and its salon, the customer API to a customer token, and throttles every API route', function () {
    foreach (Route::getRoutes()->getRoutes() as $r) {
        $uri = $r->uri();
        if (! str_starts_with($uri, 'api/')) {
            continue;
        }
        expect(hasMw($r, 'throttle'))->toBeTrue("{$uri} must be rate limited");
        // Broadcast auth: the channel callback checks active membership and branch permission itself (routes/channels.php).
        if (str_starts_with($uri, 'api/v1/staff/') && ! str_starts_with($uri, 'api/v1/staff/auth/') && $uri !== 'api/v1/staff/broadcasting/auth') {
            expect(hasMw($r, 'auth:staff') && hasMw($r, 'tenant.token'))->toBeTrue("{$uri} must use auth:staff + tenant.token");
        }
        if (str_starts_with($uri, 'api/v1/customer/') && ! str_starts_with($uri, 'api/v1/customer/auth/')) {
            expect(hasMw($r, 'auth:customer'))->toBeTrue("{$uri} must use auth:customer");
        }
    }
});

it('requires an Idempotency-Key on every retryable money, booking or redemption write in the apps (rule 6)', function () {
    $n = 0;
    foreach (Route::getRoutes()->getRoutes() as $r) {
        $uri = $r->uri();
        if (! preg_match('#^api/v1/(customer|staff)/#', $uri) || ! in_array('POST', $r->methods(), true)) {
            continue;
        }
        if (preg_match('#(bookings($|/\{booking\}/(reschedule|cancel))|/complete$|/payments?|/refunds$|payment-link|redeem|loyalty|membership|/sell$|service-use|queue/join|/checkout)#', $uri)) {
            $n++;
            expect(hasMw($r, 'idempotent'))->toBeTrue("{$uri} must honour Idempotency-Key");
        }
    }
    expect($n)->toBeGreaterThan(5);
});

it('refuses every guarded dashboard write to roles without the permission', function () {
    ['salon' => $salon, 'branch' => $branch] = $this->makeSalon();
    foreach (Feature::all() as $f) {
        Feature::enable($salon, $f);
    }
    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($r) => array_diff($r->methods(), ['GET', 'HEAD']) !== [] && $r->getDomain() === '{salon_slug}.'.config('smartbarber.domain'))
        ->map(fn ($r) => [$r, collect(mw($r))->first(fn ($m) => str_starts_with($m, 'can:'))])->filter(fn ($p) => $p[1] !== null);
    expect($routes->count())->toBeGreaterThan(50);

    foreach (PermissionCatalog::ROLES as $role) {
        $user = $this->memberOf($salon, $role, [$branch]);
        $this->enableTwoFactor($user);
        foreach ($routes as [$route, $can]) {
            if (PermissionCatalog::scope($role, substr($can, 4)) !== null) {
                continue;
            }
            $path = preg_replace('/\{[^}]+\}/', '01AAAAAAAAAAAAAAAAAAAAAAAA', $route->uri());
            foreach (array_diff($route->methods(), ['GET', 'HEAD']) as $m) {
                app('auth')->forgetGuards();
                $status = $this->actingAs($user, 'web')->json($m, $this->salonUrl($salon, '/'.$path), [])->status();
                // With an id in the path, route-model binding may answer 404 for the placeholder first.
                expect(str_contains($route->uri(), '{') ? in_array($status, [403, 404], true) : $status === 403)
                    ->toBeTrue("{$role} {$m} {$route->uri()} answered {$status}");
            }
        }
    }
});
