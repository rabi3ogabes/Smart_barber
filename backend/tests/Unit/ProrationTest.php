<?php

use App\Modules\Billing\Support\Proration;
use Carbon\CarbonImmutable;

$at = fn (string $d) => CarbonImmutable::parse($d, 'UTC');

it('prorates an upgrade halfway through a 30-day period', function () use ($at) {
    $p = Proration::change(29900, 59900, $at('2026-11-01 09:00'), $at('2026-12-01 09:00'), $at('2026-11-16 18:30'));

    // 30-day period, 15 days left: credit half of 299.00, charge half of 599.00.
    expect($p)->toBe(['period_days' => 30, 'remaining_days' => 15, 'unused' => 14950, 'charge' => 29950, 'net' => 15000]);
});

it('gives a downgrade back as a negative net', function () use ($at) {
    $p = Proration::change(59900, 29900, $at('2026-11-01'), $at('2026-12-01'), $at('2026-11-21'));

    expect($p['remaining_days'])->toBe(10)->and($p['unused'])->toBe(19967)->and($p['charge'])->toBe(9967)->and($p['net'])->toBe(-10000);
});

it('rounds half up on the exact integer ratio, never with floats', function () use ($at) {
    // 100 × 1/3 = 33.33… → 33; 100 × 2/3 = 66.66… → 67; 5 × 1/2 = 2.5 → 3.
    expect(Proration::share(100, 1, 3))->toBe(33)->and(Proration::share(100, 2, 3))->toBe(67)->and(Proration::share(5, 1, 2))->toBe(3)
        ->and(Proration::share(0, 1, 2))->toBe(0)->and(Proration::share(100, 0, 30))->toBe(0)->and(Proration::share(100, 5, 0))->toBe(0);

    // A 31-day month, 1 day left.
    $p = Proration::change(31000, 62000, $at('2026-12-01'), $at('2027-01-01'), $at('2026-12-31 23:59'));
    expect($p)->toBe(['period_days' => 31, 'remaining_days' => 1, 'unused' => 1000, 'charge' => 2000, 'net' => 1000]);
});

it('charges nothing on the last day and everything on the first', function () use ($at) {
    expect(Proration::change(29900, 59900, $at('2026-11-01'), $at('2026-12-01'), $at('2026-12-01 10:00'))['net'])->toBe(0)
        ->and(Proration::change(29900, 59900, $at('2026-11-01 08:00'), $at('2026-12-01 08:00'), $at('2026-11-01 20:00'))['net'])->toBe(30000)
        ->and(Proration::change(29900, 59900, $at('2026-11-01'), $at('2026-12-01'), $at('2026-10-20'))['remaining_days'])->toBe(30);
});

it('keeps credit plus charge exact across a whole period of daily changes', function () use ($at) {
    foreach (range(0, 30) as $day) {
        $p = Proration::change(59900, 59900, $at('2026-11-01'), $at('2026-12-01'), $at('2026-11-01')->addDays($day));
        expect($p['net'])->toBe(0)->and($p['unused'])->toBe($p['charge']);
    }
});
