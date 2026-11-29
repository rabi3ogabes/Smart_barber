<?php

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Features\Feature;
use App\Core\Settings\Settings;
use App\Modules\Commission\Actions\Statements;
use App\Modules\Commission\Models\BarberCommission;
use App\Modules\Commission\Models\CommissionDeduction;
use App\Modules\Commission\Models\CommissionRule;
use App\Modules\Commission\Support\RuleResolver;
use App\Modules\Pos\Actions\AddOrderItem;
use App\Modules\Pos\Actions\CompletePosOrder;
use App\Modules\Pos\Actions\OpenOrder;
use App\Modules\Pos\Actions\RefundOrderItems;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Staff\Models\Barber;
use Carbon\CarbonImmutable;
use Tests\Support\PosFixture;

function cmFixture(object $test): PosFixture
{
    $f = PosFixture::make($test);
    Feature::enable($f->b->salon, Feature::COMMISSION);
    $f->openShift(0);

    return $f;
}

function cmRule(PosFixture $f, array $attrs): CommissionRule
{
    return $f->run(fn () => CommissionRule::query()->create($attrs + [
        'applies_to' => 'service', 'calc' => 'percent', 'value' => 1000, 'effective_from' => '2020-01-01', 'created_by' => $f->owner()->id,
    ]));
}

/** A completed sale of [type, ref, barber, qty, amount] lines, paid in cash. */
function cmSell(PosFixture $f, array $lines): PosOrder
{
    return $f->run(function () use ($f, $lines) {
        $order = app(OpenOrder::class)($f->b->branch, $f->owner(), $f->b->customer);
        foreach ($lines as [$type, $ref, $barber, $qty, $amount]) {
            app(AddOrderItem::class)($order, $type, $ref, $qty ?? 1, $barber, $amount);
        }
        $order->refresh();

        return app(CompletePosOrder::class)($order, $f->owner(), [['method' => 'cash', 'amount' => $order->total_amount]]);
    });
}

function cmEarned(PosFixture $f, ?Barber $barber = null): array
{
    return $f->run(fn () => BarberCommission::query()->when($barber, fn ($q) => $q->where('barber_id', $barber->id))->orderBy('id')
        ->get()->map(fn ($c) => [$c->kind, $c->type, $c->commission_amount])->all());
}

it('applies the most specific rule: barber+service > barber+category > barber > service > category > salon default', function () {
    $f = cmFixture($this);
    $b = $f->b;
    $cat = $b->haircut->category_id;
    $levels = [
        6 => ['value' => 1000],
        5 => ['target_type' => 'service_category', 'target_id' => $cat, 'value' => 1500],
        4 => ['target_type' => 'service', 'target_id' => $b->haircut->id, 'value' => 2000],
        3 => ['barber_id' => $b->barberA->id, 'value' => 2500],
        2 => ['barber_id' => $b->barberA->id, 'target_type' => 'service_category', 'target_id' => $cat, 'value' => 3000],
        1 => ['barber_id' => $b->barberA->id, 'target_type' => 'service', 'target_id' => $b->haircut->id, 'value' => 4000],
    ];
    $rules = [];
    foreach ($levels as $level => $attrs) {
        $rules[$level] = cmRule($f, $attrs);
        expect($rules[$level]->level())->toBe($level);
    }
    $resolve = fn (Barber $barber, int $serviceId) => $f->run(fn () => (new RuleResolver)->resolve($barber->id, 'service', 'service', $serviceId, $cat, now('Asia/Qatar')->toDateString()))?->value;

    // Peel the levels off one by one: each time the next most specific wins.
    foreach ([1 => 4000, 2 => 3000, 3 => 2500, 4 => 2000, 5 => 1500, 6 => 1000] as $level => $expected) {
        expect($resolve($b->barberA, $b->haircut->id))->toBe($expected);
        $f->run(fn () => $rules[$level]->forceFill(['is_active' => false])->save());
    }
    expect($resolve($b->barberA, $b->haircut->id))->toBeNull();

    // Another barber never gets barber A's rules; the beard (same category) skips the haircut-only rules.
    foreach ($rules as $r) {
        $f->run(fn () => $r->forceFill(['is_active' => true])->save());
    }
    expect($resolve($b->barberB, $b->haircut->id))->toBe(2000)->and($resolve($b->barberA, $b->beard->id))->toBe(3000);

    // Effective dates: a newer rule at the same level takes over from its start date.
    cmRule($f, ['barber_id' => $b->barberA->id, 'target_type' => 'service', 'target_id' => $b->haircut->id, 'value' => 4500, 'effective_from' => now()->addDays(10)->toDateString()]);
    expect($resolve($b->barberA, $b->haircut->id))->toBe(4000)
        ->and($f->run(fn () => (new RuleResolver)->resolve($b->barberA->id, 'service', 'service', $b->haircut->id, $cat, now()->addDays(11)->toDateString()))->value)->toBe(4500);
});

it('earns on checkout: percent before tax, fixed per unit, tips at the tips share, tiers by month-to-date sales', function () {
    $f = cmFixture($this);
    $b = $f->b;
    cmRule($f, ['value' => 1000, 'tiers' => [['from_amount' => 10000, 'value' => 1500]]]); // 10%, 15% from QAR 100 this month
    cmRule($f, ['applies_to' => 'product', 'calc' => 'fixed', 'value' => 500]); // QAR 5 per product
    $f->run(fn () => Settings::set($b->salon, 'commission.tips_share_bp', 8000));

    cmSell($f, [[ItemType::Service, $b->haircut->public_id, $b->barberA, 1, null], [ItemType::Product, $f->wax->public_id, $b->barberA, 2, null], [ItemType::Tip, null, $b->barberA, 1, 1000]]);
    expect(cmEarned($f))->toBe([['service', 'earn', 600], ['product', 'earn', 1000], ['tip', 'earn', 800]]);

    // QAR 60 earlier + QAR 60 now = 120 ≥ 100: this line is paid at the 15% tier.
    cmSell($f, [[ItemType::Service, $b->haircut->public_id, $b->barberA, 1, null]]);
    expect(cmEarned($f)[3])->toBe(['service', 'earn', 900]);

    // Lines without a barber earn nothing; with the feature off, nothing is written.
    cmSell($f, [[ItemType::Product, $f->wax->public_id, null, 1, null]]);
    Feature::disable($b->salon, Feature::COMMISSION);
    cmSell($f, [[ItemType::Service, $b->haircut->public_id, $b->barberA, 1, null]]);
    expect(cmEarned($f))->toHaveCount(4);
});

it('reverses commission on refunds, exactly, across partial refunds', function () {
    $f = cmFixture($this);
    $b = $f->b;
    cmRule($f, ['applies_to' => 'product', 'value' => 1001]); // 10.01%: 135.00 → 13.51, which doesn't split evenly in three
    $order = cmSell($f, [[ItemType::Product, $f->wax->public_id, $b->barberA, 3, null]]);
    $line = $f->run(fn () => $order->items()->sole());
    foreach ([1, 1, 1] as $qty) {
        $f->run(fn () => app(RefundOrderItems::class)($order, $f->owner(), [['item' => $line->fresh(), 'quantity' => $qty]], 'cash', 'returned'));
    }
    $rows = $f->run(fn () => BarberCommission::query()->orderBy('id')->get());
    expect($rows->pluck('commission_amount')->all())->toBe([1351, -450, -450, -451]) // the last refund takes the remainder
        ->and($rows->sum('commission_amount'))->toBe(0)->and($rows->sum('base_amount'))->toBe(0)
        ->and($rows->where('type', 'reverse')->pluck('reverses_id')->unique()->values()->all())->toBe([$rows[0]->id]);
});

it('builds statements, adds deductions, and locks them for good on approval', function () {
    $f = cmFixture($this);
    $b = $f->b;
    cmRule($f, ['value' => 1000]);
    $first = cmSell($f, [[ItemType::Service, $b->haircut->public_id, $b->barberA, 1, null], [ItemType::Tip, null, $b->barberA, 1, 1000]]);
    cmSell($f, [[ItemType::Service, $b->beard->public_id, $b->barberB, 1, null]]);
    $today = now('Asia/Qatar')->toDateString();
    $st = app(Statements::class);

    $s = $f->run(fn () => $st->generate($b->barberA, $today, $today));
    expect($s->only(['services_amount', 'tips_amount', 'total_amount']))->toBe(['services_amount' => 600, 'tips_amount' => 1000, 'total_amount' => 1600]);
    $f->run(fn () => $st->addDeduction($s, 200, 'Advance', $f->owner()));
    $s = $f->run(fn () => $st->approve($s, $f->owner()));
    expect($s->status)->toBe('approved')->and($s->total_amount)->toBe(1400)->and($s->deductions_amount)->toBe(200);

    // Locked: the statement, its lines and deductions can't change, and it can't be regenerated.
    $locked = fn (callable $fn) => (function () use ($fn) {
        try {
            $fn();
        } catch (AppException $e) {
            return $e->errorCode;
        }

        return null;
    })();
    expect($locked(fn () => $f->run(fn () => $s->fresh()->forceFill(['total_amount' => 1])->save())))->toBe(ErrorCode::CommissionStatementLocked)
        ->and($locked(fn () => $f->run(fn () => $s->fresh()->delete())))->toBe(ErrorCode::CommissionStatementLocked)
        ->and($locked(fn () => $f->run(fn () => $st->addDeduction($s, 100, 'x', $f->owner()))))->toBe(ErrorCode::CommissionStatementLocked)
        ->and($locked(fn () => $f->run(fn () => CommissionDeduction::query()->first()->delete())))->toBe(ErrorCode::CommissionStatementLocked)
        ->and($locked(fn () => $f->run(fn () => $st->generate($b->barberA, $today, $today))))->toBe(ErrorCode::CommissionStatementLocked)
        ->and($locked(fn () => $f->run(fn () => BarberCommission::query()->where('statement_id', $s->id)->first()->forceFill(['statement_id' => null])->save())))->toBe(ErrorCode::CommissionStatementLocked)
        ->and(fn () => $f->run(fn () => BarberCommission::query()->first()->forceFill(['commission_amount' => 1])->save()))->toThrow(LogicException::class);

    // A refund after approval is a new line for the next statement, never a change to the locked one.
    $this->travelTo(CarbonImmutable::now('Asia/Qatar')->addDay()->setTime(12, 0));
    $line = $f->run(fn () => $first->items()->where('type', 'service')->sole());
    $f->run(fn () => app(RefundOrderItems::class)($first, $f->owner(), [['item' => $line, 'quantity' => 1]], 'cash', 'unhappy'));
    $tomorrow = now('Asia/Qatar')->toDateString();
    expect($f->run(fn () => $s->fresh()->total_amount))->toBe(1400)
        ->and($f->run(fn () => $st->generate($b->barberA, $tomorrow, $tomorrow))->total_amount)->toBe(-600);

    // Periods can't overlap another statement, or run longer than 62 days.
    expect($locked(fn () => $f->run(fn () => $st->generate($b->barberA, $today, $tomorrow))))->toBe(ErrorCode::CommissionPeriodInvalid)
        ->and($locked(fn () => $f->run(fn () => $st->generate($b->barberB, '2026-01-01', '2026-06-01'))))->toBe(ErrorCode::CommissionPeriodInvalid);
});
