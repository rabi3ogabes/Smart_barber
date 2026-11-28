<?php

use App\Core\Authorization\PermissionCatalog as P;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Tenancy\Tenancy;
use App\Modules\Booking\Actions\CreateBooking;
use App\Modules\Booking\Enums\BookingSource;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Customer\Models\CustomerDue;
use App\Modules\Payment\Enums\PaymentKind;
use App\Modules\Payment\Models\Payment;
use App\Modules\Pos\Actions\AddOrderItem;
use App\Modules\Pos\Actions\ApplyDiscount;
use App\Modules\Pos\Actions\CashShifts;
use App\Modules\Pos\Actions\CompletePosOrder;
use App\Modules\Pos\Actions\EditDraft;
use App\Modules\Pos\Actions\OpenOrder;
use App\Modules\Pos\Actions\RefundOrderItems;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Enums\OrderStatus;
use App\Modules\Pos\Models\Invoice;
use App\Modules\Pos\Models\PosOrderItem;
use App\Modules\Pos\Support\ShiftReport;
use Tests\Support\BookingFixture as F;
use Tests\Support\PosFixture;

function posCode(callable $fn): ?ErrorCode
{
    try {
        $fn();
    } catch (AppException $e) {
        return $e->errorCode;
    }

    return null;
}

describe('totals and VAT', function () {
    it('extracts inclusive VAT per line, rounding half-up, after an allocated order discount', function () {
        $f = PosFixture::make($this, taxBp: 500, inclusive: true); // 5 % included
        $order = $f->order([[ItemType::Service, $f->b->haircut->public_id], [ItemType::Product, $f->wax->public_id, 1]]);
        // 60.00 + 45.00; a 10.00 order discount splits 60:45 → 5.72 + 4.28.
        $order = $f->run(fn () => app(ApplyDiscount::class)($order, $f->owner(), 'fixed', 1000, 'loyal client'));
        $items = $f->run(fn () => $order->items()->get());

        expect($items->pluck('discount_amount')->all())->toBe([572, 428])
            // tax = round(5428 × 500 / 10500) = 258.47 → 258; round(4072 × 500 / 10500) = 193.90 → 194
            ->and($items->pluck('tax_amount')->all())->toBe([258, 194])
            ->and($items->pluck('line_total')->all())->toBe([5428, 4072])
            ->and([$order->subtotal_amount, $order->discount_amount, $order->tax_amount, $order->total_amount])->toBe([10500, 1000, 452, 9500]);
    });

    it('adds exclusive VAT on top, never taxes or discounts tips, and caps a fixed discount at the line', function () {
        $f = PosFixture::make($this, taxBp: 500, inclusive: false);
        $order = $f->order([[ItemType::Product, $f->wax->public_id, 3], [ItemType::Tip, null, 1, 1500]]);
        $item = $f->run(fn () => $order->items()->where('type', 'product')->sole());
        $order = $f->run(fn () => app(ApplyDiscount::class)($order, $f->owner(), 'percent', 3333, 'promo', $item)); // 33.33 % of 135.00

        $line = $f->run(fn () => $item->refresh());
        // 13500 × 33.33 % = 4499.55 → 4500 off; 9000 net; VAT 5 % = 450; tip untouched.
        expect([$line->discount_amount, $line->tax_amount, $line->line_total])->toBe([4500, 450, 9450])
            ->and([$order->tip_amount, $order->tax_amount, $order->total_amount])->toBe([1500, 450, 10950]);

        $order = $f->run(fn () => app(ApplyDiscount::class)($order, $f->owner(), 'fixed', 999999, 'all of it', $item));
        expect($f->run(fn () => $item->refresh())->discount_amount)->toBe(13500);
    });
});

describe('checkout', function () {
    it('takes split payments with cash change, links the open shift, issues a gapless invoice', function () {
        $f = PosFixture::make($this);
        $shift = $f->openShift(10000);
        $order = $f->order([[ItemType::Service, $f->b->haircut->public_id], [ItemType::Product, $f->wax->public_id, 1]]); // 105.00

        $done = $f->run(fn () => app(CompletePosOrder::class)($order, $f->owner(), [
            ['method' => 'card', 'amount' => 5000],
            ['method' => 'cash', 'amount' => 5500, 'tendered' => 10000],
        ]));

        $payments = $f->run(fn () => Payment::query()->orderBy('id')->get());
        expect($done->status)->toBe(OrderStatus::Completed)
            ->and($done->paid_amount)->toBe(10500)
            ->and($done->cash_shift_id)->toBe($shift->id)
            ->and($payments->pluck('amount')->all())->toBe([5000, 5500])
            ->and($payments[1]->change_amount)->toBe(4500)
            ->and($payments[1]->cash_shift_id)->toBe($shift->id)
            ->and($payments[0]->cash_shift_id)->toBeNull();

        $invoice = $f->run(fn () => Invoice::query()->sole());
        expect($invoice->number)->toBe('INV-'.now('Asia/Qatar')->year.'-000001')
            ->and($invoice->total_amount)->toBe(10500)
            ->and($invoice->lines_snapshot)->toHaveCount(2);

        $second = $f->haircutOrder();
        $f->run(fn () => app(CompletePosOrder::class)($second, $f->owner(), [['method' => 'card', 'amount' => 6000]]));
        expect($f->run(fn () => Invoice::query()->orderBy('id')->pluck('sequence')->all()))->toBe([1, 2]);
    });

    it('refuses payments that do not add up, cash without an open shift, and edits after completion', function () {
        $f = PosFixture::make($this);
        $order = $f->haircutOrder();
        expect(posCode(fn () => $f->run(fn () => app(CompletePosOrder::class)($order, $f->owner(), [['method' => 'card', 'amount' => 5999]]))))->toBe(ErrorCode::PaymentsDoNotCoverTotal)
            ->and(posCode(fn () => $f->run(fn () => app(CompletePosOrder::class)($order, $f->owner(), [['method' => 'cash', 'amount' => 6000]]))))->toBe(ErrorCode::CashShiftRequired)
            ->and(posCode(fn () => $f->run(fn () => app(CompletePosOrder::class)($order, $f->owner(), [['method' => 'cash', 'amount' => 6000, 'tendered' => 5000]]))))->toBe(ErrorCode::CashShiftRequired);

        $f->openShift();
        expect(posCode(fn () => $f->run(fn () => app(CompletePosOrder::class)($order, $f->owner(), [['method' => 'cash', 'amount' => 6000, 'tendered' => 5000]]))))->toBe(ErrorCode::PaymentTenderedTooLow)
            ->and($f->run(fn () => Payment::query()->count()))->toBe(0); // nothing half-written

        $done = $f->run(fn () => app(CompletePosOrder::class)($order, $f->owner(), [['method' => 'cash', 'amount' => 6000]]));
        expect(posCode(fn () => $f->run(fn () => app(AddOrderItem::class)($done, ItemType::Tip, null, 1, null, 500))))->toBe(ErrorCode::PosOrderNotDraft)
            ->and(fn () => $f->run(fn () => $done->forceFill(['total_amount' => 1])->save()))->toThrow(LogicException::class)
            ->and(fn () => $f->run(fn () => PosOrderItem::query()->first()->forceFill(['unit_price' => 1])->save()))->toThrow(LogicException::class)
            ->and(fn () => $f->run(fn () => Payment::query()->first()->forceFill(['amount' => 1])->save()))->toThrow(LogicException::class)
            ->and(fn () => $f->run(fn () => Invoice::query()->first()->delete()))->toThrow(LogicException::class);
    });

    it('opens a checkout from a booking with its agreed prices, then completes the visit', function () {
        $f = PosFixture::make($this);
        $booking = $f->run(fn () => app(CreateBooking::class)($f->b->branch, $f->b->customer, $f->b->haircut(), F::at('10:00'), BookingSource::Dashboard, $f->b->barberA));
        $f->run(fn () => $f->b->haircut->forceFill(['base_price' => 9900])->save()); // a later price change must not apply

        $order = $f->run(fn () => app(OpenOrder::class)($f->b->branch, $f->owner(), null, $booking));
        $again = $f->run(fn () => app(OpenOrder::class)($f->b->branch, $f->owner(), null, $booking));
        expect($again->id)->toBe($order->id)
            ->and($order->customer_id)->toBe($f->b->customer->id)
            ->and($order->total_amount)->toBe(6000)
            ->and($f->run(fn () => $order->items()->sole()->barber_id))->toBe($f->b->barberA->id);

        $f->run(fn () => app(CompletePosOrder::class)($order, $f->owner(), [['method' => 'card', 'amount' => 6000]]));
        expect($f->run(fn () => $booking->fresh()->status))->toBe(BookingStatus::Completed)
            ->and($f->run(fn () => $f->b->customer->fresh()))->visits_count->toBe(1)->total_spent_amount->toBe(6000);
    });

    it('settles an outstanding no-show fee through a balance-due line', function () {
        $f = PosFixture::make($this);
        $f->run(fn () => CustomerDue::query()->create(['customer_id' => $f->b->customer->id, 'type' => 'no_show_fee', 'amount' => 2500, 'currency' => 'QAR']));
        $order = $f->order([[ItemType::Service, $f->b->haircut->public_id], [ItemType::Due]]);
        expect($order->total_amount)->toBe(8500)
            ->and(posCode(fn () => $f->run(fn () => app(AddOrderItem::class)($order, ItemType::Due, null))))->toBe(ErrorCode::PosItemInvalid);

        $f->run(fn () => app(CompletePosOrder::class)($order, $f->owner(), [['method' => 'card', 'amount' => 8500]]));
        expect($f->run(fn () => $f->b->customer->fresh()->balanceOwed()))->toBe(0);
    });

    it('voids a draft but never a sale', function () {
        $f = PosFixture::make($this);
        $draft = $f->haircutOrder();
        expect($f->run(fn () => app(EditDraft::class)->void($draft, $f->owner(), 'mistake'))->status)->toBe(OrderStatus::Void);
        $sale = $f->haircutOrder();
        $f->run(fn () => app(CompletePosOrder::class)($sale, $f->owner(), [['method' => 'card', 'amount' => 6000]]));
        expect(posCode(fn () => $f->run(fn () => app(EditDraft::class)->void($sale, $f->owner(), null))))->toBe(ErrorCode::PosOrderNotDraft);
    });
});

describe('refunds', function () {
    it('refunds some units as new negative rows, a credit note, and the right status — never touching the sale', function () {
        $f = PosFixture::make($this, taxBp: 500, inclusive: true);
        $shift = $f->openShift(0);
        $order = $f->order([[ItemType::Product, $f->wax->public_id, 3]]); // 3 × 45.00 = 135.00, VAT 6.43
        $f->run(fn () => app(CompletePosOrder::class)($order, $f->owner(), [['method' => 'cash', 'amount' => 13500]]));
        $item = $f->run(fn () => $order->items()->sole());

        $partial = $f->run(fn () => app(RefundOrderItems::class)($order, $f->owner(), [['item' => $item, 'quantity' => 1]], 'cash', 'damaged'));
        expect($partial->status)->toBe(OrderStatus::PartiallyRefunded)->and($partial->refunded_amount)->toBe(4500);

        $refund = $f->run(fn () => Payment::query()->where('kind', PaymentKind::Refund->value)->sole());
        $original = $f->run(fn () => Payment::query()->where('kind', PaymentKind::Payment->value)->sole());
        expect($refund->amount)->toBe(-4500)
            ->and($refund->refund_of_payment_id)->toBe($original->id)
            ->and($refund->cash_shift_id)->toBe($shift->id)
            ->and($original->fresh()->amount)->toBe(13500); // untouched

        $cn = $f->run(fn () => Invoice::query()->where('kind', 'credit_note')->sole());
        expect($cn->number)->toBe('CN-'.now('Asia/Qatar')->year.'-000001')
            ->and($cn->total_amount)->toBe(-4500)
            ->and($cn->tax_amount)->toBe(-215); // 643 split 215/214/214: first unit takes the extra minor unit

        expect(posCode(fn () => $f->run(fn () => app(RefundOrderItems::class)($order, $f->owner(), [['item' => $item, 'quantity' => 3]], 'cash', 'x'))))->toBe(ErrorCode::RefundQuantityInvalid)
            ->and(posCode(fn () => $f->run(fn () => app(RefundOrderItems::class)($order, $f->owner(), [['item' => $item, 'quantity' => 1]], 'card', 'x'))))->toBe(ErrorCode::RefundExceedsPayment);

        $all = $f->run(fn () => app(RefundOrderItems::class)($order, $f->owner(), [['item' => $item, 'quantity' => 2]], 'cash', 'rest'));
        expect($all->status)->toBe(OrderStatus::Refunded)
            ->and($all->refunded_amount)->toBe(13500)
            ->and($f->run(fn () => Invoice::query()->where('kind', 'credit_note')->sum('tax_amount')))->toEqual(-643)
            ->and($f->run(fn () => Payment::query()->sum('amount')))->toEqual(0)
            ->and($f->run(fn () => ShiftReport::for($shift->fresh())))->cash_sales->toBe(13500)->cash_refunds->toBe(13500)->expected->toBe(0);
    });
});

it('closes a shift with expected vs counted cash', function () {
    $f = PosFixture::make($this);
    $shift = $f->openShift(20000);
    $order = $f->haircutOrder();
    $f->run(fn () => app(CompletePosOrder::class)($order, $f->owner(), [['method' => 'cash', 'amount' => 6000, 'tendered' => 10000]]));
    $f->run(fn () => app(CashShifts::class)->move($shift, $f->owner(), 'paid_out', 1500, 'milk for coffee'));
    $f->run(fn () => app(CashShifts::class)->move($shift, $f->owner(), 'paid_in', 500, 'change top-up'));

    $closed = $f->run(fn () => app(CashShifts::class)->close($shift, $f->owner(), 24800));
    expect([$closed->expected_cash, $closed->counted_cash, $closed->variance])->toBe([25000, 24800, -200]) // 200 + 60 − 15 + 5
        ->and(posCode(fn () => $f->run(fn () => app(CashShifts::class)->close($shift, $f->owner(), 1))))->toBe(ErrorCode::CashShiftNotOpen)
        ->and(posCode(fn () => $f->run(fn () => app(CashShifts::class)->move($shift, $f->owner(), 'paid_in', 1, 'late'))))->toBe(ErrorCode::CashShiftNotOpen);

    $f->openShift();
    expect(posCode(fn () => $f->openShift()))->toBe(ErrorCode::CashShiftAlreadyOpen);
});

describe('discount permission', function () {
    it('lets a receptionist discount up to the threshold, and needs a manager above it', function () {
        $f = PosFixture::make($this);
        $reception = $this->memberOf($f->b->salon, P::RECEPTIONIST, [$f->b->branch]);
        $manager = $this->memberOf($f->b->salon, P::BRANCH_MANAGER, [$f->b->branch]);
        $order = $f->haircutOrder(); // 60.00, threshold 20 % = 12.00

        $asReception = fn (string $calc, int $value) => $f->run(function () use ($f, $reception, $order, $calc, $value) {
            Tenancy::set($f->b->salon, $reception->membershipIn((int) $f->b->salon->id));

            return app(ApplyDiscount::class)($order, $reception, $calc, $value, 'goodwill');
        });
        expect($asReception('fixed', 1200)->discount_amount)->toBe(1200);
        expect(posCode(fn () => $asReception('fixed', 100)))->toBe(ErrorCode::DiscountApprovalRequired)
            ->and($f->run(fn () => $order->refresh()->discount_amount))->toBe(1200); // rolled back

        $byManager = $f->run(function () use ($f, $manager, $order) {
            Tenancy::set($f->b->salon, $manager->membershipIn((int) $f->b->salon->id)); // act as the manager in their branch

            return app(ApplyDiscount::class)($order, $manager, 'percent', 1000, 'regular');
        });
        expect($byManager->discount_amount)->toBe(1680) // 12.00 + 10 % of the remaining 48.00 (discounts stack in order)
            ->and($f->run(fn () => $order->discounts()->reorder('id', 'desc')->first()->approved_by))->toBe($manager->id);
    });
});
