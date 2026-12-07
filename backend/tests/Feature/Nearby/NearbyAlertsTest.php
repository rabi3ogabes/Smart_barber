<?php

use App\Core\Authorization\PermissionCatalog as P;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Features\Feature;
use App\Modules\Billing\Support\PlatformSettings;
use App\Modules\Booking\Actions\CreateBooking;
use App\Modules\Booking\Enums\BookingSource;
use App\Modules\Nearby\Actions\SaveNearby;
use App\Modules\Nearby\Models\NearbyEvent;
use App\Modules\Nearby\Models\NearbySettings;
use App\Modules\Nearby\Models\NearbyZone;
use App\Modules\Nearby\Support\NearbyLimits;
use App\Modules\Notification\Models\NotificationLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\WalletFixture;
use Tests\TestCase;

/*
 * Phase 16 — nearby alerts (ADR-021). The app only reports a geofence entry; the server decides.
 */

const NEARBY_LAT = 25.2854;
const NEARBY_LNG = 51.5310;

function nearbyError(callable $fn): ?ErrorCode
{
    try {
        $fn();
    } catch (AppException $e) {
        return $e->errorCode;
    }

    return null;
}

/** Qatar wall-clock time today (the branch timezone). */
function nearbyAt(string $time, int $days = 0): CarbonImmutable
{
    return CarbonImmutable::parse('2026-12-14 '.$time, 'Asia/Qatar')->addDays($days);
}

/**
 * A salon with the nearby add-on, the salon setting on and a 1 km zone on its branch.
 *
 * @param  array<string, mixed>  $settings
 * @return array{0: WalletFixture, 1: NearbyZone}
 */
function nearbySalon(TestCase $test, string $slug = 'salon-a', array $settings = [], bool $consent = true): array
{
    $f = WalletFixture::make($test, $slug, wallet: false);
    $salon = $f->perks->p->b->salon;
    Feature::enable($salon, Feature::NEARBY_ALERTS);
    $zone = $f->run(function () use ($f, $settings) {
        $f->perks->p->b->branch->forceFill(['timezone' => 'Asia/Qatar'])->save();
        app(SaveNearby::class)->settings($settings + [
            'enabled' => true, 'max_per_day' => 1, 'max_per_week' => 3, 'min_gap_hours' => 24,
            'skip_if_booked_today' => true, 'skip_if_visited_days' => 3,
        ]);

        return app(SaveNearby::class)->zone($f->perks->p->b->branch, [
            'lat' => NEARBY_LAT, 'lng' => NEARBY_LNG, 'radius_m' => 1000,
            'title' => ['en' => 'You are close', 'ar' => 'أنت قريب'], 'body' => ['en' => 'A chair is free now.', 'ar' => 'يوجد كرسي متاح الآن.'],
            'active_from' => '09:00:00', 'active_until' => '21:00:00', 'is_active' => true,
        ]);
    });
    if ($consent) {
        app('auth')->forgetGuards();
        $test->putJson("/api/v1/customer/nearby/consent?salon={$slug}", ['granted' => true, 'platform' => 'ios'], $test->customerHeaders($f->account))->assertOk();
    }

    return [$f, $zone];
}

/** @return array{notified: bool, id: string} */
function nearbyEnter(TestCase $test, WalletFixture $f, NearbyZone $zone, ?string $eventId = null, string $slug = 'salon-a', array $at = [NEARBY_LAT, NEARBY_LNG]): array
{
    app('auth')->forgetGuards(); // one identity per request (see HairHistoryTest)
    $res = $test->postJson("/api/v1/customer/nearby/entries?salon={$slug}", [
        'zone' => $zone->public_id, 'event_id' => $eventId ?? (string) Str::uuid(), 'lat' => $at[0], 'lng' => $at[1],
    ], $test->customerHeaders($f->account))->assertOk();

    return $res->json('data');
}

function nearbyLast(WalletFixture $f): NearbyEvent
{
    return $f->run(fn () => NearbyEvent::query()->latest('id')->firstOrFail());
}

beforeEach(function () {
    Queue::fake();
    $this->travelTo(nearbyAt('14:00'));
});

describe('limits', function () {
    it('refuses salon settings and zones beyond the platform ceilings', function () {
        [$f] = nearbySalon($this, consent: false);
        $save = app(SaveNearby::class);
        $settings = ['enabled' => true, 'max_per_day' => 1, 'max_per_week' => 3, 'min_gap_hours' => 24, 'skip_if_booked_today' => true, 'skip_if_visited_days' => 3];
        $zone = ['lat' => NEARBY_LAT, 'lng' => NEARBY_LNG, 'radius_m' => 1000, 'title' => ['en' => 'Hi'], 'body' => ['en' => 'Hi'], 'active_from' => '09:00:00', 'active_until' => '21:00:00', 'is_active' => true];
        $branch = $f->perks->p->b->branch;

        $f->run(function () use ($save, $settings, $zone, $branch) {
            expect(nearbyError(fn () => $save->settings(['max_per_day' => 2] + $settings)))->toBe(ErrorCode::NearbyOutsideLimits)
                ->and(nearbyError(fn () => $save->settings(['max_per_week' => 4] + $settings)))->toBe(ErrorCode::NearbyOutsideLimits)
                ->and(nearbyError(fn () => $save->settings(['min_gap_hours' => 2] + $settings)))->toBe(ErrorCode::NearbyOutsideLimits)
                ->and(nearbyError(fn () => $save->zone($branch, ['radius_m' => 6000] + $zone)))->toBe(ErrorCode::NearbyOutsideLimits)
                ->and(nearbyError(fn () => $save->zone($branch, ['radius_m' => 50] + $zone)))->toBe(ErrorCode::NearbyOutsideLimits)
                ->and(nearbyError(fn () => $save->zone($branch, ['active_from' => '22:00:00'] + $zone)))->toBe(ErrorCode::NearbyOutsideLimits)
                ->and(nearbyError(fn () => $save->zone($branch, ['radius_m' => 5000, 'title' => ['en' => '<b>Hi</b>']] + $zone)))->toBeNull();
            expect(NearbyZone::query()->sole()->title)->toBe(['en' => 'Hi']);
        });
    });

    it('applies a lowered platform ceiling at decision time, without the salon saving again', function () {
        PlatformSettings::set('nearby.max_per_day', 2);
        PlatformSettings::set('nearby.min_gap_hours', 1);
        [$f, $zone] = nearbySalon($this, settings: ['max_per_day' => 2, 'min_gap_hours' => 1]);

        expect(nearbyEnter($this, $f, $zone)['notified'])->toBeTrue();
        PlatformSettings::set('nearby.max_per_day', 1);
        $this->travelTo(nearbyAt('16:00'));

        expect(nearbyEnter($this, $f, $zone)['notified'])->toBeFalse()->and(nearbyLast($f)->reason)->toBe('daily_cap');
    });

    it('measures distance in metres', function () {
        expect(round(NearbyLimits::distanceM(NEARBY_LAT, NEARBY_LNG, NEARBY_LAT + 0.009, NEARBY_LNG)))->toBeGreaterThan(990.0)->toBeLessThan(1010.0);
    });
});

describe('consent', function () {
    it('hands zones to the app only after the customer opts in, and stops on revoke', function () {
        [$f, $zone] = nearbySalon($this, consent: false);
        $h = $this->customerHeaders($f->account);

        $this->getJson('/api/v1/customer/nearby?salon=salon-a', $h)->assertOk()
            ->assertJsonPath('data.available', true)->assertJsonPath('data.consent', false)->assertJsonPath('data.zones', []);
        $this->putJson('/api/v1/customer/nearby/consent?salon=salon-a', ['granted' => true, 'platform' => 'android'], $h)->assertOk()
            ->assertJsonPath('data.consent', true)->assertJsonPath('data.zones.0.id', $zone->public_id)->assertJsonPath('data.zones.0.radius_m', 1000);
        $this->putJson('/api/v1/customer/nearby/consent?salon=salon-a', ['granted' => false], $h)->assertOk()
            ->assertJsonPath('data.consent', false)->assertJsonPath('data.zones', []);

        expect(nearbyEnter($this, $f, $zone)['notified'])->toBeFalse()->and(nearbyLast($f)->reason)->toBe('no_consent');
    });

    it('refuses an opt-in when the salon has not bought the add-on', function () {
        [$f] = nearbySalon($this, consent: false);
        Feature::disable($f->perks->p->b->salon, Feature::NEARBY_ALERTS);

        $this->putJson('/api/v1/customer/nearby/consent?salon=salon-a', ['granted' => true], $this->customerHeaders($f->account))
            ->assertStatus(409)->assertJsonPath('code', 'NEARBY_NOT_AVAILABLE');
        $this->getJson('/api/v1/customer/nearby?salon=salon-a', $this->customerHeaders($f->account))->assertOk()->assertJsonPath('data.available', false);
    });
});

describe('decision engine', function () {
    it('sends one welcome alert, idempotent on the app event id, then cools down', function () {
        [$f, $zone] = nearbySalon($this);
        $id = (string) Str::uuid();

        $first = nearbyEnter($this, $f, $zone, $id);
        $retry = nearbyEnter($this, $f, $zone, $id);
        expect($first['notified'])->toBeTrue()->and($retry['id'])->toBe($first['id']);

        $f->run(function () use ($first) {
            expect(NearbyEvent::query()->count())->toBe(1);
            $logs = NotificationLog::query()->where('event_key', 'nearby.welcome')->get();
            expect($logs)->not->toBeEmpty()->and(NearbyEvent::query()->sole()->notification_log_id)->toBe($logs->first()->id)
                ->and($logs->first()->variables['event'])->toBe($first['id']);
        });

        $this->travelTo(nearbyAt('15:00'));
        $res = $this->postJson('/api/v1/customer/nearby/entries?salon=salon-a', ['zone' => $zone->public_id, 'event_id' => 'second-entry'], $this->customerHeaders($f->account))->assertOk();
        expect($res->json('data.notified'))->toBeFalse()->and($res->json('data'))->not->toHaveKey('reason')
            ->and(nearbyLast($f)->reason)->toBe('cooldown');
    });

    it('records why each entry was skipped', function (string $reason, Closure $arrange, ?array $at = null) {
        PlatformSettings::set('nearby.min_gap_hours', 1);
        [$f, $zone] = nearbySalon($this, settings: ['min_gap_hours' => 1, 'max_per_week' => 1]);
        $arrange($f, $zone, $this);

        $out = nearbyEnter($this, $f, $zone, at: $at ?? [NEARBY_LAT, NEARBY_LNG]);

        expect($out['notified'])->toBeFalse()->and(nearbyLast($f)->reason)->toBe($reason)
            ->and($f->run(fn () => NotificationLog::query()->where('event_key', 'nearby.welcome')->count()))->toBe(0);
    })->with([
        'salon switched it off' => ['disabled', fn ($f) => $f->run(fn () => NearbySettings::current()->forceFill(['enabled' => false])->save())],
        'zone paused' => ['disabled', fn ($f, $zone) => $f->run(fn () => $zone->forceFill(['is_active' => false])->save())],
        'add-on expired' => ['disabled', fn ($f) => Feature::disable($f->perks->p->b->salon, Feature::NEARBY_ALERTS)],
        'phone far from the branch' => ['outside_zone', fn () => null, [NEARBY_LAT + 0.05, NEARBY_LNG]],
        'outside active hours' => ['quiet_hours', fn ($f, $z, $t) => $t->travelTo(nearbyAt('22:30'))],
        'visited yesterday' => ['recent_visit', fn ($f) => $f->run(fn () => $f->perks->p->b->customer->forceFill(['last_visit_at' => now()->subDay()])->save())],
    ]);

    it('does not invite a customer who already has a booking today', function () {
        [$f, $zone] = nearbySalon($this);
        $this->travelTo(nearbyAt('10:00'));
        $b = $f->perks->p->b;
        $b->run(fn () => app(CreateBooking::class)($b->branch, $b->customer, $b->haircut(), nearbyAt('17:00')->utc(), BookingSource::Dashboard, $b->barberA, $b->owner));
        $this->travelTo(nearbyAt('12:00'));

        expect(nearbyEnter($this, $f, $zone)['notified'])->toBeFalse()->and(nearbyLast($f)->reason)->toBe('booked_today');
    });

    it('enforces the daily and weekly caps', function () {
        PlatformSettings::set('nearby.min_gap_hours', 1);
        [$f, $zone] = nearbySalon($this, settings: ['min_gap_hours' => 1, 'max_per_day' => 1, 'max_per_week' => 2]);

        expect(nearbyEnter($this, $f, $zone)['notified'])->toBeTrue();
        $this->travelTo(nearbyAt('17:00'));
        expect(nearbyEnter($this, $f, $zone)['notified'])->toBeFalse()->and(nearbyLast($f)->reason)->toBe('daily_cap');

        $this->travelTo(nearbyAt('14:00', 1));
        expect(nearbyEnter($this, $f, $zone)['notified'])->toBeTrue();
        $this->travelTo(nearbyAt('14:00', 2));
        expect(nearbyEnter($this, $f, $zone)['notified'])->toBeFalse()->and(nearbyLast($f)->reason)->toBe('weekly_cap');
    });

    it('credits a booking made after the alert, and the tap on it', function () {
        [$f, $zone] = nearbySalon($this);
        $this->travelTo(nearbyAt('10:00'));
        $sent = nearbyEnter($this, $f, $zone);
        $this->postJson("/api/v1/customer/nearby/events/{$sent['id']}/opened?salon=salon-a", [], $this->customerHeaders($f->account))->assertOk();

        $b = $f->perks->p->b;
        $booking = $b->run(fn () => app(CreateBooking::class)($b->branch, $b->customer, $b->haircut(), nearbyAt('17:00')->utc(), BookingSource::Dashboard, $b->barberA, $b->owner));

        $event = nearbyLast($f);
        expect($event->opened_at)->not->toBeNull()->and($event->booking_id)->toBe($booking->id);
    });
});

describe('isolation and dashboard', function () {
    it('never lets another salon\'s customer or staff touch a zone', function () {
        [$a, $zoneA] = nearbySalon($this);
        [$b] = nearbySalon($this, 'salon-b');

        app('auth')->forgetGuards();
        // Salon B's customer reporting salon A's zone through salon B → not found; no event written anywhere.
        $this->postJson('/api/v1/customer/nearby/entries?salon=salon-b', ['zone' => $zoneA->public_id, 'event_id' => 'x1'], $this->customerHeaders($b->account))
            ->assertNotFound();
        expect($a->run(fn () => NearbyEvent::query()->count()))->toBe(0)->and($b->run(fn () => NearbyEvent::query()->count()))->toBe(0);

        // Salon B's owner editing salon A's branch zone → not found.
        app('auth')->forgetGuards();
        $this->actingAs($b->perks->p->owner(), 'web')
            ->put($this->salonUrl($b->perks->p->b->salon, "/nearby/branches/{$a->perks->p->b->branch->public_id}/zone"), [
                'lat' => 1, 'lng' => 1, 'radius_m' => 500, 'title' => ['en' => 'x'], 'body' => ['en' => 'x'], 'active_from' => '09:00', 'active_until' => '20:00', 'is_active' => true,
            ])->assertNotFound();
        expect($a->run(fn () => (float) NearbyZone::query()->sole()->lat))->toBe(NEARBY_LAT);
    });

    it('shows the report to managers, the unlock offer when locked, and blocks barbers from changes', function () {
        [$f, $zone] = nearbySalon($this);
        nearbyEnter($this, $f, $zone);
        $salon = $f->perks->p->b->salon;
        app('auth')->forgetGuards();

        $this->actingAs($f->perks->p->owner(), 'web')->get($this->salonUrl($salon, '/nearby'))->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Nearby/Index')->where('locked', false)
                ->where('report.sent', 1)->where('report.entries', 1)->where('report.opted_in', 1)
                ->where('branches.0.zone.id', $zone->public_id)->where('caps.max_radius_m', 5000)->where('can.manage', true));

        $this->put($this->salonUrl($salon, '/nearby/settings'), [
            'enabled' => true, 'max_per_day' => 1, 'max_per_week' => 2, 'min_gap_hours' => 48, 'skip_if_booked_today' => false, 'skip_if_visited_days' => 0,
        ])->assertRedirect()->assertSessionHasNoErrors();
        expect($f->run(fn () => NearbySettings::current()->min_gap_hours))->toBe(48);

        app('auth')->forgetGuards();
        $barber = $this->memberOf($salon, P::BARBER, [$f->perks->p->b->branch]);
        $this->actingAs($barber, 'web')->put($this->salonUrl($salon, '/nearby/settings'), [
            'enabled' => false, 'max_per_day' => 1, 'max_per_week' => 1, 'min_gap_hours' => 24, 'skip_if_booked_today' => true, 'skip_if_visited_days' => 3,
        ])->assertForbidden();

        Feature::disable($salon, Feature::NEARBY_ALERTS);
        app('auth')->forgetGuards();
        $this->actingAs($f->perks->p->owner(), 'web')->get($this->salonUrl($salon, '/nearby'))->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('locked', true)->where('report', null)->has('offer'));
    });
});
