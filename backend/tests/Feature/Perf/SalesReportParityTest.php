<?php

use App\Core\Money\Money;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderItem;
use App\Modules\Pos\Support\SalesReport;
use Carbon\CarbonImmutable;
use Tests\Support\PerksFixture;

/*
| Phase 15 (PERF-01): the sales report now aggregates in SQL. It must give exactly what the old
| in-PHP version gave — reproduced here as the reference — including per-line truncation on
| partial refunds of multi-unit lines.
*/
it('gives the same sales report as the in-memory version it replaced', function () {
    $f = PerksFixture::make($this);
    $p = $f->p;
    // Odd amounts: 3 × wax (multi-unit product), a haircut with a tip, partial refunds.
    $s1 = $f->pay($p->order([[ItemType::Service, $p->b->haircut->public_id], [ItemType::Product, $p->wax->public_id, 3], [ItemType::Tip, null, 1, 1001]]));
    $f->refund($s1, $f->line($s1, ItemType::Product), 1);
    $s2 = $f->pay($p->order([[ItemType::Service, $p->b->beard->public_id], [ItemType::Product, $p->wax->public_id, 7]]));
    $f->refund($s2, $f->line($s2, ItemType::Product), 3);
    $f->haircutSale();

    $from = CarbonImmutable::now()->subDay();
    $to = CarbonImmutable::now()->addDay();
    $new = $p->run(fn () => SalesReport::build($from, $to, null, 'QAR'));

    // The previous implementation, verbatim in spirit.
    $old = $p->run(function () use ($from, $to) {
        $m = fn (int $minor) => Money::ofMinor($minor, 'QAR');
        $orders = PosOrder::query()->whereNotNull('completed_at')->whereBetween('completed_at', [$from, $to])->get();
        $payments = Payment::query()->where('status', PaymentStatus::Succeeded->value)->whereBetween('succeeded_at', [$from, $to])->get();
        $items = PosOrderItem::query()->whereIn('pos_order_id', $orders->pluck('id'))->get();
        $net = fn (PosOrderItem $i) => $i->quantity === 0 ? 0 : intdiv($i->line_total * ($i->quantity - $i->refunded_quantity), $i->quantity);

        return [
            'summary' => ['orders' => $orders->count(), 'sales' => $m((int) $orders->sum('total_amount')), 'discounts' => $m((int) $orders->sum('discount_amount')),
                'tax' => $m((int) $orders->sum('tax_amount')), 'tips' => $m((int) $orders->sum('tip_amount')),
                'refunds' => $m((int) -$payments->where('amount', '<', 0)->sum('amount')), 'net_collected' => $m((int) $payments->sum('amount'))],
            'by_method' => $payments->groupBy('payment_method_id')->map(fn ($rows) => [(int) $rows->where('amount', '>', 0)->sum('amount'), (int) -$rows->where('amount', '<', 0)->sum('amount'), (int) $rows->sum('amount'), $rows->where('amount', '>', 0)->count()])->sort()->values()->all(),
            'by_barber' => $items->whereNotNull('barber_id')->groupBy('barber_id')->map(fn ($rows) => [
                (int) $rows->whereIn('type', [ItemType::Service, ItemType::Addon])->sum($net), (int) $rows->where('type', ItemType::Product)->sum($net),
                (int) $rows->where('type', ItemType::Tip)->sum($net), (int) $rows->whereIn('type', [ItemType::Service, ItemType::Addon])->sum('quantity'),
            ])->sort()->values()->all(),
        ];
    });

    expect($new['summary'])->toEqual($old['summary'])
        ->and(collect($new['by_method'])->map(fn ($r) => [$r['payments']->minor(), $r['refunds']->minor(), $r['net']->minor(), $r['count']])->sort()->values()->all())->toBe($old['by_method'])
        ->and(collect($new['by_barber'])->map(fn ($r) => [$r['services']->minor(), $r['products']->minor(), $r['tips']->minor(), $r['lines']])->sort()->values()->all())->toBe($old['by_barber'])
        ->and($new['summary']['orders'])->toBe(3)
        ->and($new['summary']['refunds']->minor())->toBeGreaterThan(0);
});
