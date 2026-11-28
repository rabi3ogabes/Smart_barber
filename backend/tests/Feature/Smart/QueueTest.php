<?php

use App\Core\Audit\AuditLog;
use App\Core\Authorization\PermissionCatalog as P;
use App\Core\Contracts\NotificationChannel;
use App\Core\Features\Feature;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Identity\Models\User;
use App\Core\Providers\Fakes\LogNotificationChannel;
use App\Core\Settings\Settings;
use App\Modules\Booking\Actions\CancelBooking;
use App\Modules\Booking\Actions\ChangeBookingStatus;
use App\Modules\Booking\Actions\CreateBooking;
use App\Modules\Booking\Enums\BookingSource;
use App\Modules\Booking\Models\Booking;
use App\Modules\Customer\Models\Customer;
use App\Modules\Smart\Models\QueueEntry;
use App\Modules\Smart\Support\MatchScorer;
use App\Modules\Smart\Support\QueueEstimator;
use App\Modules\Smart\Support\RebookingSettings;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia;
use Tests\Support\BookingFixture as F;

/** Barbers A and B work 10:00–18:00 (break 13:00–13:30); a haircut takes 30 + 5 minutes. Now: 11:00 Qatar. */
function queueSetup(object $test): array
{
    $test->travelTo(CarbonImmutable::parse('2027-03-10 11:00', 'Asia/Qatar'));
    $f = F::make($test);
    Feature::enable($f->salon, Feature::SMART_QUEUE);
    $channel = new LogNotificationChannel;
    app()->instance(NotificationChannel::class, $channel);
    $reception = $test->memberOf($f->salon, P::RECEPTIONIST, [$f->branch]);

    return [$f, $channel, $reception];
}

function local(?string $iso): ?string
{
    return $iso === null ? null : CarbonImmutable::parse($iso)->setTimezone('Asia/Qatar')->format('H:i');
}

/** Reception adds a walk-in; returns the entry's public id. */
function walkIn(object $test, F $f, User $reception, string $name, string $phone, array $extra = []): string
{
    app('auth')->forgetGuards();

    return $test->postJson('/api/v1/staff/queue', ['branch' => $f->branch->public_id, 'name' => $name, 'phone' => $phone, 'services' => [$f->haircut->public_id]] + $extra,
        $test->staffHeaders($reception, $f->salon) + ['Idempotency-Key' => (string) str()->uuid()])->assertCreated()->json('data.id');
}

function board(object $test, F $f, User $user): array
{
    app('auth')->forgetGuards();

    return $test->getJson('/api/v1/staff/queue?branch='.$f->branch->public_id, $test->staffHeaders($user, $f->salon))->assertOk()->json('data');
}

function estimates(object $test, F $f, User $user): array
{
    return collect(board($test, $f, $user)['entries'])->mapWithKeys(fn ($e) => [$e['customer']['name'] => local($e['estimated_start_at'])])->all();
}

it('estimates each walk-in from the barbers’ remaining bookings and service durations, and recalculates when bookings change', function () {
    [$f, $channel, $reception] = queueSetup($this);
    // Barber A is busy 11:00–11:35 with an appointment.
    $appt = $f->run(fn () => app(CreateBooking::class)($f->branch, $f->customer, $f->haircut(), CarbonImmutable::now(), BookingSource::Dashboard, $f->barberA, $f->owner));

    walkIn($this, $f, $reception, 'Xavi', '+97455100001');
    walkIn($this, $f, $reception, 'Yusuf', '+97455100002');
    walkIn($this, $f, $reception, 'Zaid', '+97455100003', ['barber' => $f->barberA->public_id]);
    // Xavi → B now; Yusuf → A at 11:35 (A comes first in order); Zaid waits for A after Yusuf.
    expect(estimates($this, $f, $reception))->toBe(['Xavi' => '11:00', 'Yusuf' => '11:35', 'Zaid' => '12:10']);
    $b = board($this, $f, $reception);
    expect(collect($b['entries'])->pluck('position')->all())->toBe([1, 2, 3])
        ->and($b['entries'][0]['likely_barber']['id'])->toBe($f->barberB->public_id)
        ->and(collect($b['barbers'])->firstWhere('id', $f->barberA->public_id)['busy_until'])->not->toBeNull();

    // The appointment is cancelled: the line moves up straight away.
    $f->run(fn () => app(CancelBooking::class)($appt, $f->owner, 'test', overridePolicy: true));
    expect(estimates($this, $f, $reception))->toBe(['Xavi' => '11:00', 'Yusuf' => '11:00', 'Zaid' => '11:35']);

    // Time passes: a recalculation uses the barbers' remaining time.
    $this->travelTo(CarbonImmutable::parse('2027-03-10 12:50', 'Asia/Qatar'));
    $f->run(fn () => app(QueueEstimator::class)->recalculate($f->branch));
    // Both barbers break 13:00–13:30, so a 35-minute haircut can't start before 13:30.
    expect(estimates($this, $f, $reception))->toBe(['Xavi' => '13:30', 'Yusuf' => '13:30', 'Zaid' => '14:05']);
});

it('serves priority first, tells the front of the line once, and calls the next person to a barber', function () {
    [$f, $channel, $reception] = queueSetup($this);
    $first = walkIn($this, $f, $reception, 'Xavi', '+97455100001');
    walkIn($this, $f, $reception, 'Yusuf', '+97455100002');
    walkIn($this, $f, $reception, 'Vip', '+97455100009', ['priority' => 'vip']);
    $names = fn () => collect(board($this, $f, $reception)['entries'])->pluck('customer.name')->all();
    expect($names())->toBe(['Vip', 'Xavi', 'Yusuf']);
    $next = collect($channel->sent)->where('event', 'queue.you_are_next')->values();
    expect($next)->toHaveCount(2); // Xavi was first, then Vip moved ahead of him

    app('auth')->forgetGuards();
    $called = $this->postJson('/api/v1/staff/queue/call-next', ['branch' => $f->branch->public_id, 'barber' => $f->barberB->public_id], $this->staffHeaders($reception, $f->salon))->assertOk();
    expect($called->json('data.customer.name'))->toBe('Vip')->and($called->json('data.status'))->toBe('called')
        ->and($called->json('data.assigned_barber.id'))->toBe($f->barberB->public_id);
    expect(collect($channel->sent)->where('event', 'queue.called')->count())->toBe(1);
    // Xavi heard "you're next" when he first reached the front; he isn't told twice.
    expect(collect($channel->sent)->where('event', 'queue.you_are_next')->pluck('variables.entry')->first())->toBe($first)
        ->and(collect($channel->sent)->where('event', 'queue.you_are_next')->count())->toBe(2);
});

it('moves someone with a required reason that is audited', function () {
    [$f, , $reception] = queueSetup($this);
    walkIn($this, $f, $reception, 'Xavi', '+97455100001');
    $y = walkIn($this, $f, $reception, 'Yusuf', '+97455100002');
    app('auth')->forgetGuards();
    $h = $this->staffHeaders($reception, $f->salon);
    $this->postJson("/api/v1/staff/queue/{$y}/reorder", ['position' => 1], $h)->assertUnprocessable();
    $this->postJson("/api/v1/staff/queue/{$y}/reorder", ['position' => 1, 'reason' => 'Has a flight to catch'], $h)->assertOk()->assertJsonPath('data.position', 1);
    expect(collect(board($this, $f, $reception)['entries'])->pluck('customer.name')->all())->toBe(['Yusuf', 'Xavi']);
    expect($f->run(fn () => AuditLog::query()->where('event', 'queue.reordered')->sole()->new_values))->toMatchArray(['position' => 1, 'reason' => 'Has a flight to catch']);
});

it('starts a walk-in as a normal booking with the barber, and finishing completes it', function () {
    [$f, , $reception] = queueSetup($this);
    $x = walkIn($this, $f, $reception, 'Xavi', '+97455100001');
    app('auth')->forgetGuards();
    $h = $this->staffHeaders($reception, $f->salon);
    $this->postJson("/api/v1/staff/queue/{$x}/start", [], $h)->assertStatus(422)->assertJsonPath('code', 'BARBER_NOT_ELIGIBLE'); // nobody assigned yet
    $this->postJson("/api/v1/staff/queue/{$x}/assign", ['barber' => $f->barberB->public_id], $h)->assertOk();
    $started = $this->postJson("/api/v1/staff/queue/{$x}/start", [], $h)->assertOk()->assertJsonPath('data.status', 'in_service');
    $booking = $f->run(fn () => Booking::query()->where('public_id', $started->json('data.booking'))->sole());
    expect($booking->source->value)->toBe('queue')->and($booking->status->value)->toBe('in_service')->and($booking->barber_id)->toBe($f->barberB->id)
        ->and(local($booking->starts_at->toIso8601ZuluString()))->toBe('11:00');
    $this->postJson("/api/v1/staff/queue/{$x}/start", [], $h)->assertStatus(409)->assertJsonPath('code', 'QUEUE_INVALID_TRANSITION');
    $this->postJson("/api/v1/staff/queue/{$x}/finish", [], $h)->assertOk()->assertJsonPath('data.status', 'done');
    expect($f->run(fn () => $booking->fresh()->status->value))->toBe('completed');

    // Completing the visit elsewhere (the staff app's booking screen) also closes the queue entry.
    $y = walkIn($this, $f, $reception, 'Yusuf', '+97455100002', ['barber' => $f->barberA->public_id]);
    app('auth')->forgetGuards();
    $this->postJson("/api/v1/staff/queue/{$y}/call", ['barber' => $f->barberA->public_id], $this->staffHeaders($reception, $f->salon))->assertOk();
    $by = $this->postJson("/api/v1/staff/queue/{$y}/start", [], $this->staffHeaders($reception, $f->salon))->json('data.booking');
    $f->run(fn () => app(ChangeBookingStatus::class)->complete(Booking::query()->where('public_id', $by)->sole(), $f->owner));
    expect($f->run(fn () => QueueEntry::query()->where('public_id', $y)->sole()->status))->toBe('done');
});

it('lets barbers run only their own chair', function () {
    [$f, , $reception] = queueSetup($this);
    $x = walkIn($this, $f, $reception, 'Xavi', '+97455100001');
    $barberA = User::query()->findOrFail($f->barberA->user_id);
    app('auth')->forgetGuards();
    $h = $this->staffHeaders($barberA, $f->salon);
    expect(board($this, $f, $barberA)['can'])->toBe(['manage' => false, 'own_barber' => $f->barberA->public_id]);
    $this->postJson("/api/v1/staff/queue/{$x}/reorder", ['position' => 1, 'reason' => 'nope'], $h)->assertNotFound();
    $this->postJson('/api/v1/staff/queue/call-next', ['branch' => $f->branch->public_id, 'barber' => $f->barberB->public_id], $h)->assertNotFound();
    $this->postJson('/api/v1/staff/queue/call-next', ['branch' => $f->branch->public_id], $h)->assertOk()->assertJsonPath('data.assigned_barber.id', $f->barberA->public_id);
});

it('lets customers join from the app, see their place, and leave', function () {
    [$f, , $reception] = queueSetup($this);
    walkIn($this, $f, $reception, 'Xavi', '+97455100001');
    walkIn($this, $f, $reception, 'Yusuf', '+97455100002');
    $account = CustomerAccount::query()->create(['phone' => '+97455000777', 'name' => 'Omar', 'locale' => 'en']);
    $h = fn () => tap($this->customerHeaders($account), fn () => app('auth')->forgetGuards());
    $q = '?salon=salon-a';

    $this->getJson("/api/v1/customer/queue{$q}", $h())->assertOk()->assertJsonPath('data.entry', null)
        ->assertJsonPath('data.branches.0.waiting', 2);
    $this->getJson("/api/v1/customer/queue/estimate{$q}&branch={$f->branch->public_id}&services[]={$f->haircut->public_id}", $h())->assertOk()->assertJsonPath('data.wait_minutes', 35);
    $join = fn () => $this->postJson("/api/v1/customer/queue{$q}", ['branch' => $f->branch->public_id, 'services' => [$f->haircut->public_id]], $h() + ['Idempotency-Key' => (string) str()->uuid()]);
    $entry = $join()->assertCreated()->assertJsonPath('data.position', 3)->assertJsonPath('data.ahead', 2)->assertJsonPath('data.estimated_wait_minutes', 35)->json('data.id');
    $join()->assertStatus(409)->assertJsonPath('code', 'QUEUE_ALREADY_JOINED');
    expect($f->run(fn () => Customer::query()->where('customer_account_id', $account->id)->count()))->toBe(1);
    $this->getJson("/api/v1/customer/queue{$q}", $h())->assertJsonPath('data.entry.id', $entry)->assertJsonPath('data.entry.status', 'waiting');

    $other = CustomerAccount::query()->create(['phone' => '+97455000888', 'locale' => 'en']);
    app('auth')->forgetGuards();
    $this->deleteJson("/api/v1/customer/queue/{$entry}{$q}", [], $this->customerHeaders($other))->assertNotFound();
    $this->deleteJson("/api/v1/customer/queue/{$entry}{$q}", [], $h())->assertOk()->assertJsonPath('data.status', 'left');
    $this->getJson("/api/v1/customer/queue{$q}", $h())->assertJsonPath('data.entry', null);
});

it('refuses joining when no barber has time left today, and without the feature', function () {
    [$f, , $reception] = queueSetup($this);
    $this->travelTo(CarbonImmutable::parse('2027-03-10 17:45', 'Asia/Qatar')); // 15 minutes of shift left
    app('auth')->forgetGuards();
    $this->postJson('/api/v1/staff/queue', ['branch' => $f->branch->public_id, 'name' => 'Late', 'phone' => '+97455100001', 'services' => [$f->haircut->public_id]],
        $this->staffHeaders($reception, $f->salon) + ['Idempotency-Key' => (string) str()->uuid()])->assertStatus(409)->assertJsonPath('code', 'QUEUE_CLOSED');

    Feature::disable($f->salon, Feature::SMART_QUEUE);
    $this->travelTo(CarbonImmutable::parse('2027-03-10 11:00', 'Asia/Qatar'));
    app('auth')->forgetGuards();
    $this->getJson('/api/v1/staff/queue?branch='.$f->branch->public_id, $this->staffHeaders($reception, $f->salon))->assertForbidden()->assertJsonPath('code', 'FEATURE_NOT_AVAILABLE');
    $account = CustomerAccount::query()->create(['phone' => '+97455000777', 'locale' => 'en']);
    $this->getJson('/api/v1/customer/queue?salon=salon-a', $this->customerHeaders($account))->assertForbidden();
});

it('shows the board in the dashboard and runs it on the session', function () {
    [$f, , $reception] = queueSetup($this);
    $this->actingAs($f->owner, 'web');
    $this->get($this->salonUrl($f->salon, '/queue'))->assertInertia(fn (AssertableInertia $p) => $p->component('Queue/Index')
        ->where('branch', $f->branch->public_id)->has('services', 2)->where('priorities', ['appointment', 'vip', 'normal']));
    $this->postJson($this->salonUrl($f->salon, '/queue/walk-ins'), ['branch' => $f->branch->public_id, 'name' => 'Xavi', 'phone' => '55100001', 'services' => [$f->haircut->public_id]])->assertCreated();
    $this->getJson($this->salonUrl($f->salon, '/queue/board?branch='.$f->branch->public_id))->assertOk()
        ->assertJsonPath('data.entries.0.customer.name', 'Xavi')->assertJsonPath('data.entries.0.customer.phone', '+97455100001')->assertJsonPath('data.can.manage', true);
});

it('lets managers tune reminders, match weights and the queue size', function () {
    [$f] = queueSetup($this);
    $this->actingAs($f->owner, 'web');
    $this->get($this->salonUrl($f->salon, '/settings/smart'))->assertInertia(fn (AssertableInertia $p) => $p->component('Settings/Smart')
        ->where('rebooking.offset_days', 3)->where('weights.specialty', 25)->where('queueMax', 30)->where('stats.sent', 0));
    $valid = ['rebooking' => ['offset_days' => 2, 'cap_days' => 21, 'late_days' => 10, 'quiet_start' => '22:00', 'quiet_end' => '09:00', 'snooze_days' => 14],
        'weights' => ['specialty' => 40, 'history' => 30, 'preferred' => 10, 'rating' => 10, 'availability' => 10, 'load' => 0], 'queue_max' => 12];
    $this->put($this->salonUrl($f->salon, '/settings/smart'), ['weights' => array_fill_keys(MatchScorer::FACTORS, 0)] + $valid)->assertSessionHasErrors('weights');
    $this->put($this->salonUrl($f->salon, '/settings/smart'), ['rebooking' => ['quiet_start' => '25:00'] + $valid['rebooking']] + $valid)->assertSessionHasErrors('rebooking.quiet_start');
    $this->put($this->salonUrl($f->salon, '/settings/smart'), $valid)->assertSessionHasNoErrors();
    expect($f->run(fn () => RebookingSettings::for($f->salon)))->toMatchArray(['offset_days' => 2, 'cap_days' => 21, 'quiet_start' => '22:00'])
        ->and($f->run(fn () => Settings::get($f->salon, 'smart.matching.weights')))->toMatchArray(['specialty' => 40, 'load' => 0])
        ->and($f->run(fn () => Settings::get($f->salon, 'smart.queue.max_waiting')))->toBe(12);
});
