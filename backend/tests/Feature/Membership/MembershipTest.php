<?php

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Modules\Booking\Actions\CreateBooking;
use App\Modules\Booking\Enums\BookingSource;
use App\Modules\Catalog\Pricing\PricingService;
use App\Modules\Membership\Actions\ApplyMembership;
use App\Modules\Membership\Actions\ManageMembership;
use App\Modules\Membership\Actions\RunRenewals;
use App\Modules\Membership\Actions\SellAtPos;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Membership\Models\MembershipCharge;
use App\Modules\Membership\Models\MembershipUsage;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Pos\Actions\EditDraft;
use App\Modules\Pos\Actions\OpenOrder;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Enums\OrderStatus;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderDiscount;
use Tests\Support\BookingFixture as F;
use Tests\Support\PerksFixture;

function memberCode(callable $fn): ?ErrorCode
{
    try {
        $fn();
    } catch (AppException $e) {
        return $e->errorCode;
    }

    return null;
}

/** Opens a haircut (+ optional beard) draft and applies the membership. */
function coveredSale(PerksFixture $f, bool $beard = false): PosOrder
{
    $lines = [[ItemType::Service, $f->p->b->haircut->public_id]];
    if ($beard) {
        $lines[] = [ItemType::Service, $f->p->b->beard->public_id];
    }
    $order = $f->p->order($lines);
    $f->p->run(fn () => app(ApplyMembership::class)($order, $f->p->owner()));

    return $order->refresh();
}

describe('selling', function () {
    it('starts a membership when the POS sale is paid, with a paid charge for the first term', function () {
        $f = PerksFixture::make($this);
        $cm = $f->member($f->plan());

        expect($cm->status)->toBe('active')
            ->and($cm->price_snapshot)->toBe(20000)
            ->and($cm->ends_on->toDateString())->toBe(now('Asia/Qatar')->addMonthNoOverflow()->subDay()->toDateString())
            ->and($f->p->run(fn () => MembershipCharge::query()->sole()->only(['kind', 'status'])))->toBe(['kind' => 'purchase', 'status' => 'paid']);
    });

    it('allows one active membership per plan, even when two sales race to checkout', function () {
        $f = PerksFixture::make($this);
        $plan = $f->plan();
        $a = $f->p->order();
        $b = $f->p->order();
        $f->p->run(fn () => app(SellAtPos::class)->plan($a, $plan));
        $f->p->run(fn () => app(SellAtPos::class)->plan($b, $plan));
        $f->pay($a);

        expect(memberCode(fn () => $f->pay($b)))->toBe(ErrorCode::MembershipAlreadyActive)
            ->and($b->refresh()->status)->toBe(OrderStatus::Draft) // the whole checkout rolled back
            ->and($f->p->run(fn () => Payment::query()->where('payable_id', $b->id)->count()))->toBe(0)
            ->and(memberCode(fn () => $f->p->run(fn () => app(SellAtPos::class)->plan($f->p->order(), $plan))))->toBe(ErrorCode::MembershipAlreadyActive);
    });

    it('needs a customer on the sale', function () {
        $f = PerksFixture::make($this);
        $plan = $f->plan();
        $order = $f->p->run(fn () => app(OpenOrder::class)($f->p->b->branch, $f->p->owner()));
        expect(memberCode(fn () => $f->p->run(fn () => app(SellAtPos::class)->plan($order, $plan))))->toBe(ErrorCode::CustomerRequired);
    });
});

describe('usage limits', function () {
    it('covers an included service, discounts extras, and enforces uses per day and per term', function () {
        $f = PerksFixture::make($this);
        $cm = $f->member($f->plan());

        $first = coveredSale($f, beard: true);
        expect($first->total_amount)->toBe(3600); // haircut free, beard 40 − 10 %
        $f->pay($first);

        // Over the daily limit: not free, but still the extras discount — and the till is told why.
        $second = $f->p->haircutOrder();
        $result = $f->p->run(fn () => app(ApplyMembership::class)($second, $f->p->owner()));
        expect($result->covered)->toBe(0)->and($result->limited)->toBe(ErrorCode::MembershipDailyLimit)
            ->and($second->refresh()->total_amount)->toBe(5400);

        $this->travel(1)->days();
        $f->pay(coveredSale($f));
        $this->travel(1)->days();
        $third = $f->p->haircutOrder();
        expect($f->p->run(fn () => app(ApplyMembership::class)($third, $f->p->owner()))->limited)->toBe(ErrorCode::MembershipQuotaUsed)
            ->and($f->p->run(fn () => (int) MembershipUsage::query()->where('customer_membership_id', $cm->id)->sum('quantity')))->toBe(2);
    });

    it('refuses with the limit when nothing at all can be applied', function () {
        $f = PerksFixture::make($this);
        $f->member($f->plan(['extras_discount_bp' => 0]));
        $f->pay(coveredSale($f));
        expect(memberCode(fn () => coveredSale($f)))->toBe(ErrorCode::MembershipDailyLimit)
            ->and(memberCode(fn () => $f->p->run(fn () => app(ApplyMembership::class)($f->p->order([[ItemType::Product, $f->p->wax->public_id]]), $f->p->owner()))))->toBe(ErrorCode::MembershipNothingToApply);
    });

    it('caps an unlimited service at its fair-use cap', function () {
        $f = PerksFixture::make($this);
        $f->member($f->plan(['max_uses_per_day' => 5, 'extras_discount_bp' => 0, 'services' => [['service_id' => $f->p->b->haircut->id, 'quantity' => null, 'fair_use_cap' => 3]]]));
        foreach (range(1, 3) as $i) {
            $f->pay(coveredSale($f));
        }
        expect(memberCode(fn () => coveredSale($f)))->toBe(ErrorCode::MembershipQuotaUsed);
    });

    it('gives the use back when the discount is removed, the draft voided, or the covered line refunded', function () {
        $f = PerksFixture::make($this);
        $cm = $f->member($f->plan(['max_uses_per_day' => 3, 'extras_discount_bp' => 0]));
        $used = fn () => $f->p->run(fn () => (int) MembershipUsage::query()->where('customer_membership_id', $cm->id)->sum('quantity'));

        $order = coveredSale($f);
        $f->p->run(fn () => app(EditDraft::class)->removeDiscount($order, PosOrderDiscount::query()->where('pos_order_id', $order->id)->sole()));
        expect($used())->toBe(0);

        $order = coveredSale($f);
        $f->p->run(fn () => app(EditDraft::class)->void($order, $f->p->owner(), null));
        expect($used())->toBe(0);

        $order = $f->pay(coveredSale($f));
        expect($used())->toBe(1);
        $f->refund($order, $f->line($order));
        expect($used())->toBe(0)
            ->and($f->p->run(fn () => MembershipUsage::query()->where('type', 'reverse')->count()))->toBe(3);
    });

    it('applies the membership a booking quote showed when the booking is checked out', function () {
        $f = PerksFixture::make($this);
        $f->member($f->plan());
        $quote = $f->p->run(fn () => app(PricingService::class)->quote($f->p->b->branch, [$f->p->b->haircut, $f->p->b->beard], customer: $f->p->b->customer));
        expect($quote->total()->minor())->toBe(3600);

        $booking = $f->p->run(fn () => app(CreateBooking::class)($f->p->b->branch, $f->p->b->customer, $f->p->b->haircut(), F::at('10:00', 0 + 3), BookingSource::Dashboard, $f->p->b->barberA, $f->p->owner()));
        $order = $f->p->run(fn () => app(OpenOrder::class)($f->p->b->branch, $f->p->owner(), booking: $booking));
        expect($order->refresh()->total_amount)->toBe(0)
            ->and($f->p->run(fn () => MembershipUsage::query()->count()))->toBe(1);
    });
});

describe('pause, cancel and renewal', function () {
    it('pauses within the plan limits, blocks use while paused, and gives back unused days on resume', function () {
        $f = PerksFixture::make($this);
        $cm = $f->member($f->plan());
        $ends = $cm->ends_on->copy();

        expect(memberCode(fn () => $f->p->run(fn () => app(ManageMembership::class)->pause($cm, 15))))->toBe(ErrorCode::MembershipPauseNotAllowed);
        $f->p->run(fn () => app(ManageMembership::class)->pause($cm, 10));
        expect($cm->refresh()->status)->toBe('paused')
            ->and($cm->ends_on->toDateString())->toBe($ends->copy()->addDays(10)->toDateString())
            ->and(memberCode(fn () => coveredSale($f)))->toBe(ErrorCode::MembershipNotUsable);

        $this->travel(3)->days();
        $f->p->run(fn () => app(ManageMembership::class)->resume($cm));
        expect($cm->refresh()->status)->toBe('active')
            ->and($cm->ends_on->toDateString())->toBe($ends->copy()->addDays(3)->toDateString()) // 7 unused days given back
            ->and(memberCode(fn () => $f->p->run(fn () => app(ManageMembership::class)->pause($cm, 2))))->toBe(ErrorCode::MembershipPauseNotAllowed); // one pause per term
    });

    it('resumes a pause automatically when it ends', function () {
        $f = PerksFixture::make($this);
        $cm = $f->member($f->plan());
        $f->p->run(fn () => app(ManageMembership::class)->pause($cm, 5));
        $this->travel(5)->days();
        expect($f->p->run(fn () => app(RunRenewals::class)())['resumed'])->toBe(1)
            ->and($cm->refresh()->status)->toBe('active');
    });

    it('bills a due renewal once, renews at the POS, and keeps the current term usable when paid early', function () {
        $f = PerksFixture::make($this);
        $cm = $f->member($f->plan(['max_uses_per_day' => 2, 'extras_discount_bp' => 0]));
        $f->pay(coveredSale($f));
        $f->pay(coveredSale($f));

        $this->travelTo($cm->renew_at->copy()->subDays(2)->setTime(12, 0));
        $order = $f->p->order();
        $f->p->run(fn () => app(SellAtPos::class)->renewal($order, $cm));
        $f->pay($order); // paid two days early
        $cm->refresh();
        expect($cm->ends_on->toDateString())->toBe($cm->period_starts_on->copy()->addMonthsNoOverflow(2)->subDay()->toDateString())
            ->and(memberCode(fn () => coveredSale($f)))->toBe(ErrorCode::MembershipQuotaUsed); // still the old term

        $this->travel(2)->days(); // the new term has started
        expect(coveredSale($f)->total_amount)->toBe(0);
        expect($f->p->run(fn () => app(RunRenewals::class)())['rolled'])->toBe(1)
            ->and($f->p->run(fn () => MembershipCharge::query()->where('customer_membership_id', $cm->id)->where('status', 'paid')->count()))->toBe(2);
    });

    it('creates one pending charge when due, expires after the grace days, and fails the charge', function () {
        $f = PerksFixture::make($this);
        $cm = $f->member($f->plan());
        $this->travelTo($cm->renew_at->copy()->setTime(9, 0));
        expect($f->p->run(fn () => app(RunRenewals::class)())['due'])->toBe(1)
            ->and($f->p->run(fn () => app(RunRenewals::class)())['due'])->toBe(0);

        $this->travel(3)->days();
        $f->p->run(fn () => app(RunRenewals::class)());
        expect($cm->refresh()->status)->toBe('expired')
            ->and($f->p->run(fn () => MembershipCharge::query()->where('kind', 'renewal')->sole()->status))->toBe('failed');
    });

    it('cancels now or at the end of the term', function () {
        $f = PerksFixture::make($this);
        $cm = $f->member($f->plan());
        $f->p->run(fn () => app(ManageMembership::class)->cancel($cm, atPeriodEnd: true));
        expect($cm->refresh()->status)->toBe('active')->and($cm->auto_renew)->toBeFalse();
        $this->travelTo($cm->ends_on->copy()->addDay()->setTime(9, 0));
        expect($f->p->run(fn () => app(RunRenewals::class)())['due'])->toBe(0)
            ->and($cm->refresh()->status)->toBe('cancelled');

        $other = $f->member($f->plan(['name' => ['ar' => 'ب', 'en' => 'Other']]));
        $f->p->run(fn () => app(ManageMembership::class)->cancel($other, atPeriodEnd: false));
        expect($other->refresh()->status)->toBe('cancelled')
            ->and(memberCode(fn () => coveredSale($f)))->toBe(ErrorCode::MembershipNotUsable);
    });

    it('charges a saved card for the renewal and extends the term; a declined card fails the charge', function () {
        $f = PerksFixture::make($this);
        $cm = $f->member($f->plan());
        $f->p->run(fn () => CustomerMembership::query()->whereKey($cm->id)->update(['gateway_subscription_ref' => 'card_ok']));
        $ends = $cm->ends_on->copy();
        $this->travelTo($cm->renew_at->copy()->setTime(9, 0));
        $f->p->run(fn () => app(RunRenewals::class)());

        $charge = $f->p->run(fn () => MembershipCharge::query()->where('kind', 'renewal')->sole());
        expect($charge->status)->toBe('paid')
            ->and($f->p->run(fn () => Payment::query()->find($charge->payment_id)?->status))->toBe(PaymentStatus::Succeeded)
            ->and($cm->refresh()->ends_on->toDateString())->toBe($ends->copy()->addDay()->addMonthsNoOverflow(1)->subDay()->toDateString());

        $f->p->run(fn () => CustomerMembership::query()->whereKey($cm->id)->update(['gateway_subscription_ref' => 'fail_card']));
        $this->travelTo($cm->refresh()->renew_at->copy()->setTime(9, 0));
        $f->p->run(fn () => app(RunRenewals::class)());
        expect($f->p->run(fn () => MembershipCharge::query()->where('kind', 'renewal')->orderByDesc('id')->first()->status))->toBe('failed');
    });

    it('ends the membership when its sale is refunded', function () {
        $f = PerksFixture::make($this);
        $plan = $f->plan();
        $order = $f->p->order();
        $f->p->run(fn () => app(SellAtPos::class)->plan($order, $plan));
        $order = $f->pay($order);
        $f->refund($order, $f->line($order, ItemType::Membership));
        expect($f->p->run(fn () => CustomerMembership::query()->sole()->status))->toBe('cancelled');
    });
});
