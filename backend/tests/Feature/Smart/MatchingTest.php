<?php

use App\Core\Identity\Models\CustomerAccount;
use App\Core\Settings\Settings;
use App\Modules\Booking\Models\Booking;
use App\Modules\Staff\Models\Barber;
use Carbon\CarbonImmutable;
use Tests\Support\BookingFixture as F;

/**
 * Barber A: 4 past visits with this customer, rated 4.8 by 10 clients, no listed specialty.
 * Barber B: lists fades, is the customer's preferred barber, no reviews yet.
 * The haircut service is a fade.
 */
function matchSetup(object $test): array
{
    $f = F::make($test);
    $account = CustomerAccount::query()->create(['phone' => '+97455000001', 'name' => 'Ali', 'locale' => 'en']);
    $f->run(function () use ($f, $account) {
        $f->customer->forceFill(['customer_account_id' => $account->id, 'preferred_barber_id' => $f->barberB->id])->save();
        $f->haircut->forceFill(['specialty' => 'fade'])->save();
        Barber::query()->whereKey($f->barberB->id)->update(['specialties' => json_encode(['fade', 'beard'])]);
        Barber::query()->whereKey($f->barberA->id)->update(['rating_avg' => 4.8, 'rating_count' => 10]);
        foreach ([40, 30, 20, 10] as $daysAgo) {
            $s = CarbonImmutable::now()->subDays($daysAgo)->setTime(9, 0);
            Booking::query()->create(['branch_id' => $f->branch->id, 'customer_id' => $f->customer->id, 'barber_id' => $f->barberA->id, 'starts_at' => $s, 'ends_at' => $s->addMinutes(30), 'blocked_until' => $s->addMinutes(35), 'status' => 'completed', 'source' => 'dashboard', 'subtotal_amount' => 6000, 'total_amount' => 6000, 'currency' => 'QAR', 'quote_snapshot' => []]);
        }
    });

    return [$f, $account];
}

function matches(object $test, F $f, CustomerAccount $account): array
{
    app('auth')->forgetGuards();
    $q = http_build_query(['salon' => 'salon-a', 'branch' => $f->branch->public_id, 'services' => [$f->haircut->public_id], 'date' => F::day(3)]);

    return $test->getJson("/api/v1/customer/barber-matches?{$q}", $test->customerHeaders($account))->assertOk()->json('data');
}

it('scores each barber 0–100 with the reasons that weighed most', function () use (&$f) {
    [$f, $account] = matchSetup($this);
    $m = matches($this, $f, $account);
    $day = CarbonImmutable::parse(F::day(3), 'Asia/Qatar');

    // B: specialty 25×1 + history 25×0 + preferred 15×1 + rating 15×0.5 (no reviews: neutral) + free 15×1 + load 5×1 = 67.5 → 68
    expect($m[0]['barber']['id'])->toBe($f->barberB->public_id)->and($m[0]['score'])->toBe(68)
        ->and($m[0]['reasons']['en'])->toBe(['Specialises in Fades', 'Your preferred barber', 'Free '.$day->locale('en')->translatedFormat('l').' at 10:00'])
        ->and($m[0]['reasons']['ar'][1])->toBe('حلاقك المفضّل');
    // A: specialty 0 + history 25×1 + preferred 0 + rating 15×0.95 + free 15 + load 5 = 59.25 → 59
    expect($m[1]['barber']['id'])->toBe($f->barberA->public_id)->and($m[1]['score'])->toBe(59)
        ->and($m[1]['reasons']['en'])->toBe(['You’ve visited 4 times', 'Free '.$day->locale('en')->translatedFormat('l').' at 10:00', 'Rated 4.8 by 10 clients'])
        ->and($m[1]['next_free'])->toBe(CarbonImmutable::parse(F::day(3).' 10:00', 'Asia/Qatar')->utc()->toIso8601ZuluString());
});

it('follows the salon’s weights', function () {
    [$f, $account] = matchSetup($this);
    $f->run(fn () => Settings::set($f->salon, 'smart.matching.weights', ['specialty' => 0, 'history' => 100, 'preferred' => 0, 'rating' => 0, 'availability' => 0, 'load' => 0]));
    $m = matches($this, $f, $account);
    expect($m[0]['barber']['id'])->toBe($f->barberA->public_id)->and($m[0]['score'])->toBe(100)->and($m[1]['score'])->toBe(0)
        ->and($m[1]['reasons']['en'])->toBe([]);
});

it('ranks a busy barber lower on availability and load, and leaves out history for a new customer', function () {
    [$f] = matchSetup($this);
    $new = CustomerAccount::query()->create(['phone' => '+97455000777', 'locale' => 'en']);
    // Barber B is fully booked that day from 10:00 to 18:00 except the last half hour.
    $f->run(function () use ($f) {
        $start = CarbonImmutable::parse(F::day(3).' 10:00', 'Asia/Qatar')->utc();
        Booking::query()->create(['branch_id' => $f->branch->id, 'customer_id' => $f->customer->id, 'barber_id' => $f->barberB->id, 'starts_at' => $start, 'ends_at' => $start->addMinutes(445), 'blocked_until' => $start->addMinutes(445), 'status' => 'confirmed', 'source' => 'dashboard', 'subtotal_amount' => 0, 'total_amount' => 0, 'currency' => 'QAR', 'quote_snapshot' => []]);
    });
    $m = collect(matches($this, $f, $new))->keyBy('barber.id');
    // New customer: no history or preferred. A: specialty 0, rating 14.25, free at 10:00 15, load 5 → 34.25/60 = 57.
    // B: specialty 25, rating 7.5, free only at 17:30 → 15×(1 − 0.5×(450 / 840)) = 10.98, the fullest day → load 0 → 43.48/60 = 72.5 → 72.
    expect($m[$f->barberA->public_id]['score'])->toBe(57)->and($m[$f->barberB->public_id]['score'])->toBe(72);
    expect($m[$f->barberB->public_id]['reasons']['en'])->not->toContain('A lighter day');
});
