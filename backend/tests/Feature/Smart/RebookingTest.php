<?php

use App\Core\Contracts\NotificationChannel;
use App\Core\Features\Feature;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Providers\Fakes\LogNotificationChannel;
use App\Core\Settings\Settings;
use App\Modules\Booking\Actions\CreateBooking;
use App\Modules\Booking\Enums\BookingSource;
use App\Modules\Booking\Models\Booking;
use App\Modules\Customer\Models\Customer;
use App\Modules\Smart\Actions\ComputeCustomerInsights;
use App\Modules\Smart\Actions\SendRebookingReminders;
use App\Modules\Smart\Models\CustomerInsight;
use App\Modules\Smart\Models\RebookingReminder;
use Carbon\CarbonImmutable;
use Tests\Support\BookingFixture as F;

/** A completed visit for the fixture customer on a Qatar-local date at 11:00. */
function pastVisit(F $f, string $date, ?int $customerId = null): void
{
    $start = CarbonImmutable::parse("{$date} 11:00", 'Asia/Qatar')->utc();
    $f->run(fn () => Booking::query()->create([
        'branch_id' => $f->branch->id, 'customer_id' => $customerId ?? $f->customer->id, 'barber_id' => $f->barberA->id,
        'starts_at' => $start, 'ends_at' => $start->addMinutes(30), 'blocked_until' => $start->addMinutes(35),
        'status' => 'completed', 'source' => 'dashboard', 'subtotal_amount' => 6000, 'total_amount' => 6000, 'currency' => 'QAR', 'quote_snapshot' => [],
    ]));
}

/** Local Qatar time → UTC "now". */
function qatarTime(object $test, string $local): void
{
    $test->travelTo(CarbonImmutable::parse($local, 'Asia/Qatar'));
}

function rebooking(object $test): array
{
    $f = F::make($test);
    Feature::enable($f->salon, Feature::REBOOKING);
    $account = CustomerAccount::query()->create(['phone' => '+97455000001', 'name' => 'Ali', 'locale' => 'en']);
    $f->run(fn () => $f->customer->forceFill(['customer_account_id' => $account->id])->save());
    $channel = new LogNotificationChannel;
    app()->instance(NotificationChannel::class, $channel);
    // gaps 21, 28, 30 → usual gap 28 days; last visit 2027-03-01 → expected back 2027-03-29
    foreach (['2026-12-12', '2027-01-02', '2027-01-30', '2027-03-01'] as $d) {
        pastVisit($f, $d);
    }
    qatarTime($test, '2027-03-02 03:00');
    $f->run(fn () => app(ComputeCustomerInsights::class)($f->salon));

    return [$f, $account, $channel];
}

function remind(F $f): int
{
    return $f->run(fn () => app(SendRebookingReminders::class)($f->salon));
}

it('predicts the next visit from the median gap of completed visits, nightly', function () {
    [$f] = rebooking($this);
    $i = $f->run(fn () => CustomerInsight::query()->sole());
    expect($i->typical_interval_days)->toBe(28)->and($i->visits_counted)->toBe(4)
        ->and($i->last_visit_on->toDateString())->toBe('2027-03-01')->and($i->predicted_next_visit_on->toDateString())->toBe('2027-03-29');

    // A customer with a single visit gets no prediction; cancelled visits don't count.
    $other = $f->run(fn () => Customer::query()->create(['name' => 'One', 'phone' => '+97455000002']));
    pastVisit($f, '2027-02-01', $other->id);
    $f->run(fn () => app(ComputeCustomerInsights::class)($f->salon));
    expect($f->run(fn () => CustomerInsight::query()->count()))->toBe(1);
});

it('sends one reminder near the predicted date, outside quiet hours, to customers who allow it', function () {
    [$f, $account, $channel] = rebooking($this);

    qatarTime($this, '2027-03-25 12:00'); // 4 days before: too early (offset 3)
    expect(remind($f))->toBe(0);
    qatarTime($this, '2027-03-26 22:00'); // due, but quiet hours (21:00–10:00)
    expect(remind($f))->toBe(0);
    qatarTime($this, '2027-03-26 10:30');
    expect(remind($f))->toBe(1);
    expect($channel->sent)->toHaveCount(1)->and($channel->sent[0]['event'])->toBe('smart.rebooking_due')
        ->and($channel->sent[0]['variables'])->toMatchArray(['predicted_for' => '2027-03-29', 'interval_days' => 28, 'link' => 'smartbarber://rebook?salon=salon-a']);
    qatarTime($this, '2027-03-26 14:30');
    expect(remind($f))->toBe(0); // one per predicted date
    expect($f->run(fn () => RebookingReminder::query()->sole()->outcome))->toBe('pending');

    // Reminders turned off in the app → nothing.
    $f->run(fn () => RebookingReminder::query()->delete());
    $f->run(fn () => CustomerInsight::query()->update(['last_reminded_at' => null]));
    $account->forceFill(['notification_preferences' => ['reminders' => false]])->save();
    expect(remind($f))->toBe(0);
});

it('caps reminders at one per 30 days, even when the prediction moves', function () {
    [$f] = rebooking($this);
    qatarTime($this, '2027-03-26 11:00');
    expect(remind($f))->toBe(1);
    // A recompute moves the expected date (e.g. a correction): still within the cap → nothing.
    $f->run(fn () => CustomerInsight::query()->update(['predicted_next_visit_on' => '2027-04-05']));
    qatarTime($this, '2027-04-03 11:00');
    expect(remind($f))->toBe(0);
    // The setting is honoured: a 7-day cap lets it through.
    $f->run(fn () => Settings::set($f->salon, 'smart.rebooking', ['cap_days' => 7]));
    expect(remind($f))->toBe(1);
    expect($f->run(fn () => RebookingReminder::query()->count()))->toBe(2);
});

it('does not remind a customer who already has a booking coming', function () {
    [$f] = rebooking($this);
    qatarTime($this, '2027-03-26 11:00');
    $f->run(fn () => app(CreateBooking::class)($f->branch, $f->customer, $f->haircut(), CarbonImmutable::parse('2027-03-28 15:00', 'Asia/Qatar'), BookingSource::Dashboard, $f->barberA, $f->owner));
    expect(remind($f))->toBe(0);
});

it('lets the customer see it, snooze it ("Remind me later") and get one more reminder after; booking marks it booked', function () {
    [$f, $account, $channel] = rebooking($this);
    $h = function () use ($account) {
        app('auth')->forgetGuards();

        return $this->customerHeaders($account); // fresh token after each time jump
    };
    qatarTime($this, '2027-03-26 11:00');
    $this->getJson('/api/v1/customer/rebooking?salon=salon-a', $h())->assertOk()
        ->assertJsonPath('data.due', true)->assertJsonPath('data.typical_interval_days', 28)->assertJsonPath('data.predicted_next_visit_on', '2027-03-29');
    expect(remind($f))->toBe(1);

    $this->postJson('/api/v1/customer/rebooking/snooze?salon=salon-a', ['days' => 7], $h())->assertOk()
        ->assertJsonPath('data.due', false)->assertJsonPath('data.snoozed_until', '2027-04-02');
    expect($f->run(fn () => RebookingReminder::query()->sole()->outcome))->toBe('snoozed');
    qatarTime($this, '2027-03-30 11:00');
    expect(remind($f))->toBe(0); // still snoozed
    qatarTime($this, '2027-04-02 11:00');
    expect(remind($f))->toBe(1); // the customer asked for it, so the 30-day cap doesn't apply
    expect($channel->sent)->toHaveCount(2);

    $booking = $f->run(fn () => app(CreateBooking::class)($f->branch, $f->customer, $f->haircut(), CarbonImmutable::parse('2027-04-04 15:00', 'Asia/Qatar'), BookingSource::App, null, null));
    $latest = $f->run(fn () => RebookingReminder::query()->latest('id')->first());
    expect($latest->outcome)->toBe('booked')->and($latest->booking_id)->toBe($booking->id);
    $this->getJson('/api/v1/customer/rebooking?salon=salon-a', $h())->assertJsonPath('data.has_upcoming_booking', true)->assertJsonPath('data.due', false);
    $this->postJson('/api/v1/customer/rebooking/snooze?salon=salon-a', ['days' => 5], $h())->assertUnprocessable();
});

it('is off without the rebooking feature, and only for the signed-in customer', function () {
    [$f, $account] = rebooking($this);
    Feature::disable($f->salon, Feature::REBOOKING);
    $this->getJson('/api/v1/customer/rebooking?salon=salon-a', $this->customerHeaders($account))->assertForbidden()->assertJsonPath('code', 'FEATURE_NOT_AVAILABLE');
    Feature::enable($f->salon, Feature::REBOOKING);
    app('auth')->forgetGuards();
    $stranger = CustomerAccount::query()->create(['phone' => '+97455999999', 'locale' => 'en']);
    $this->getJson('/api/v1/customer/rebooking?salon=salon-a', $this->customerHeaders($stranger))->assertOk()->assertJsonPath('data', fn ($d) => empty($d));
});
