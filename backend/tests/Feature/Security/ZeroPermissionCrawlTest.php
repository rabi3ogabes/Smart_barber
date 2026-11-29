<?php

use App\Core\Authorization\Access;
use App\Core\Authorization\PermissionCatalog;
use App\Core\Features\Feature;
use App\Core\Tenancy\Tenancy;
use Illuminate\Support\Facades\Route;

/*
| Phase 15 audit (docs/audit/report.md, SEC-01). A signed-in member of the salon with NO role calls
| every dashboard route, every method, with an empty body and placeholder ids. Nothing may succeed
| (2xx/3xx) or crash (5xx): only 403, 404, 422 (validation runs before the controller's own check,
| reviewed route by route in the report) or 428 (Idempotency-Key required). The few routes that are
| a member's own data are listed with the reason.
*/
const OWN_DATA = [
    'GET notifications/feed' => 'the member’s own notifications',
    'POST notifications/read-all' => 'marks the member’s own notifications read',
    'GET time-off' => 'lists the member’s own requests (none without a barber profile)',
];

it('lets a member with no role do nothing on any dashboard route', function () {
    ['salon' => $salon, 'branch' => $branch] = $this->makeSalon();
    foreach (Feature::all() as $f) {
        Feature::enable($salon, $f);
    }
    $nobody = $this->memberOf($salon, PermissionCatalog::BARBER, [$branch]);
    Tenancy::runAs($salon, fn () => $nobody->syncRoles([]));
    Access::forget($nobody);
    $this->enableTwoFactor($nobody);
    $public = ['login', 'logout', 'locale', 'forgot-password', 'reset-password', 'two-factor', 'invitations', 'support-access', 'dev/components', 'branch'];

    $checked = 0;
    $bad = [];
    foreach (Route::getRoutes()->getRoutes() as $r) {
        if (($r->getDomain() ?? '') !== '{salon_slug}.'.config('smartbarber.domain')) {
            continue;
        }
        $uri = $r->uri();
        foreach ($public as $p) {
            if ($uri === $p || str_starts_with($uri, $p.'/')) {
                continue 2;
            }
        }
        $path = preg_replace('/\{[^}]+\}/', '01AAAAAAAAAAAAAAAAAAAAAAAA', $uri);
        foreach (array_diff($r->methods(), ['HEAD']) as $m) {
            app('auth')->forgetGuards();
            $status = $this->actingAs($nobody, 'web')->json($m, $this->salonUrl($salon, '/'.$path), [])->status();
            $checked++;
            $key = "{$m} {$uri}";
            if (! in_array($status, [403, 404, 422, 428], true) && ! ($status === 200 && isset(OWN_DATA[$key]))) {
                $bad[] = "{$status} {$key}";
            }
        }
    }

    expect($checked)->toBeGreaterThan(150)->and($bad)->toBe([]);
});
