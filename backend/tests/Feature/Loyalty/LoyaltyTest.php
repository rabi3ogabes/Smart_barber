<?php

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Features\Feature;
use App\Modules\Booking\Actions\CreateBooking;
use App\Modules\Booking\Enums\BookingSource;
use App\Modules\Catalog\Pricing\PricingService;
use App\Modules\Loyalty\Actions\AdjustBalance;
use App\Modules\Loyalty\Actions\EarnForOrder;
use App\Modules\Loyalty\Actions\ExpireLoyalty;
use App\Modules\Loyalty\Actions\RedeemAtPos;
use App\Modules\Loyalty\Actions\ReverseForRefund;
use App\Modules\Loyalty\Actions\SaveProgram;
use App\Modules\Loyalty\Models\LoyaltyReward;
use App\Modules\Loyalty\Models\LoyaltyTransaction;
use App\Modules\Pos\Actions\AddOrderItem;
use App\Modules\Pos\Actions\ApplyDiscount;
use App\Modules\Pos\Actions\EditDraft;
use App\Modules\Pos\Actions\OpenOrder;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Models\PosOrderDiscount;
use Tests\Support\BookingFixture as F;
use Tests\Support\PerksFixture;

function loyaltyCode(callable $fn): ?ErrorCode
{
    try {
        $fn();
    } catch (AppException $e) {
        return $e->errorCode;
    }

    return null;
}

describe('punch card', function () {
    it('counts one punch per paid eligible service and issues the reward on the fifth', function () {
        $f = PerksFixture::make($this);
        $card = $f->punchCard();
        foreach (range(1, 4) as $i) {
            $f->haircutSale();
        }
        expect($f->account($card)->punches)->toBe(4)
            ->and($f->p->run(fn () => LoyaltyReward::query()->count()))->toBe(0);

        $f->haircutSale();
        $reward = $f->p->run(fn () => LoyaltyReward::query()->sole());
        expect($f->account($card)->punches)->toBe(0)
            ->and($reward->status)->toBe('available')
            ->and($reward->expires_at->isAfter(now()->addDays(59)))->toBeTrue()
            // Balance = SUM of the ledger (the cache agrees with it).
            ->and($f->p->run(fn () => (int) LoyaltyTransaction::query()->where('program_id', $card->id)->sum('punches')))->toBe(0);
    });

    it('gives no punch for a non-eligible service, below the minimum spend, or for a free line', function () {
        $f = PerksFixture::make($this);
        $card = $f->punchCard(['min_spend_amount' => 5000]);
        $f->pay($f->p->order([[ItemType::Service, $f->p->b->beard->public_id]])); // not eligible
        expect($f->account($card))->toBeNull();

        $order = $f->p->haircutOrder();
        $f->p->run(fn () => app(ApplyDiscount::class)($order, $f->p->owner(), 'fixed', 2000, 'Promo')); // 40 < 50
        $f->pay($order);
        expect($f->account($card))->toBeNull();
    });

    it('earns once even when the payment and completion events both fire again', function () {
        $f = PerksFixture::make($this);
        $card = $f->punchCard();
        $order = $f->haircutSale();
        $f->p->run(fn () => app(EarnForOrder::class)($order->refresh()));
        $f->p->run(fn () => app(EarnForOrder::class)($order->refresh()));

        expect($f->account($card)->punches)->toBe(1)
            ->and($f->p->run(fn () => LoyaltyTransaction::query()->where('type', 'earn')->count()))->toBe(1);
    });

    it('takes the punch back when the sale is refunded, and voids an unused reward it had completed', function () {
        $f = PerksFixture::make($this);
        $card = $f->punchCard();
        $first = $f->haircutSale();
        $f->refund($first, $f->line($first));
        expect($f->account($card)->punches)->toBe(0);
        // Refunding twice is impossible, and re-running the listener changes nothing.
        $f->p->run(fn () => app(ReverseForRefund::class)($first->refresh()));
        expect($f->account($card)->punches)->toBe(0);

        foreach (range(1, 4) as $i) {
            $f->haircutSale();
        }
        $fifth = $f->haircutSale();
        expect($f->p->run(fn () => LoyaltyReward::query()->where('status', 'available')->count()))->toBe(1);
        $f->refund($fifth, $f->line($fifth));

        $reward = $f->p->run(fn () => LoyaltyReward::query()->sole());
        expect($reward->status)->toBe('voided')
            ->and($f->account($card)->punches)->toBe(4)
            ->and($f->p->run(fn () => (int) LoyaltyTransaction::query()->where('program_id', $card->id)->sum('punches')))->toBe(4);
    });

    it('redeems the reward as a free haircut, which earns nothing, and gives it back when the line is refunded', function () {
        $f = PerksFixture::make($this);
        $card = $f->punchCard();
        foreach (range(1, 5) as $i) {
            $f->haircutSale();
        }
        $reward = $f->p->run(fn () => LoyaltyReward::query()->sole());
        $order = $f->p->order([[ItemType::Service, $f->p->b->haircut->public_id], [ItemType::Product, $f->p->wax->public_id]]);
        $f->p->run(fn () => app(RedeemAtPos::class)->reward($order, $f->p->owner(), $reward));
        $order = $f->pay($order);

        expect($order->total_amount)->toBe(4500)
            ->and($reward->refresh()->status)->toBe('redeemed')
            ->and($f->account($card)->punches)->toBe(0); // the free haircut gives no punch

        // Second use of the same reward is refused.
        $again = $f->p->haircutOrder();
        expect(loyaltyCode(fn () => $f->p->run(fn () => app(RedeemAtPos::class)->reward($again, $f->p->owner(), $reward))))->toBe(ErrorCode::LoyaltyRewardUnavailable);

        $f->refund($order, $f->line($order));
        expect($f->p->run(fn () => $reward->refresh()->status))->toBe('available');
    });
});

describe('points', function () {
    it('earns per whole currency unit and reverses in proportion to a partial refund', function () {
        $f = PerksFixture::make($this);
        $points = $f->pointsProgram();
        $order = $f->pay($f->p->order([[ItemType::Service, $f->p->b->haircut->public_id], [ItemType::Product, $f->p->wax->public_id, 2]]));
        expect($f->account($points)->points_balance)->toBe(150); // 60 + 2 × 45

        $f->refund($order, $f->line($order, ItemType::Product));
        expect($f->account($points)->points_balance)->toBe(105);
        $f->refund($order, $f->line($order, ItemType::Product));
        $f->refund($order, $f->line($order));
        expect($f->account($points)->points_balance)->toBe(0)
            ->and($f->p->run(fn () => LoyaltyTransaction::query()->where('type', 'reverse')->count()))->toBe(3);
    });

    it('redeems points as a fixed discount and gives them back when the discount is removed or the draft voided', function () {
        $f = PerksFixture::make($this);
        $points = $f->pointsProgram();
        $f->pay($f->p->order([[ItemType::Product, $f->p->wax->public_id, 2]])); // 90 points
        $order = $f->p->haircutOrder();

        expect(loyaltyCode(fn () => $f->p->run(fn () => app(RedeemAtPos::class)->points($order, $f->p->owner(), 40))))->toBe(ErrorCode::LoyaltyBelowMinimum)
            ->and(loyaltyCode(fn () => $f->p->run(fn () => app(RedeemAtPos::class)->points($order, $f->p->owner(), 91))))->toBe(ErrorCode::LoyaltyInsufficientPoints);

        $f->p->run(fn () => app(RedeemAtPos::class)->points($order, $f->p->owner(), 80)); // 80 × 0.10 = QAR 8
        expect($order->refresh()->total_amount)->toBe(5200)
            ->and($f->account($points)->points_balance)->toBe(10)
            ->and(loyaltyCode(fn () => $f->p->run(fn () => app(RedeemAtPos::class)->points($order, $f->p->owner(), 50))))->toBe(ErrorCode::LoyaltyAlreadyApplied);

        $discount = $f->p->run(fn () => PosOrderDiscount::query()->where('pos_order_id', $order->id)->sole());
        $f->p->run(fn () => app(EditDraft::class)->removeDiscount($order, $discount));
        expect($f->account($points)->points_balance)->toBe(90);

        $f->p->run(fn () => app(RedeemAtPos::class)->points($order, $f->p->owner(), 60));
        $f->p->run(fn () => app(EditDraft::class)->void($order, $f->p->owner(), 'Walked out'));
        expect($f->account($points)->points_balance)->toBe(90);
    });

    it('refuses points worth more than what is left to pay', function () {
        $f = PerksFixture::make($this);
        $f->pointsProgram(['point_value' => 100]); // 1 point = QAR 1
        $f->pay($f->p->order([[ItemType::Product, $f->p->wax->public_id, 3]])); // 135 points
        $order = $f->p->order([[ItemType::Product, $f->p->wax->public_id]]);

        expect(loyaltyCode(fn () => $f->p->run(fn () => app(RedeemAtPos::class)->points($order, $f->p->owner(), 100))))->toBe(ErrorCode::LoyaltyRedeemTooLarge)
            ->and($f->p->run(fn () => PosOrderDiscount::query()->count()))->toBe(0); // rolled back
    });

    it('expires points first-in first-out, once per day', function () {
        $f = PerksFixture::make($this);
        $points = $f->pointsProgram(['min_redeem' => 10]);
        $f->pay($f->p->order([[ItemType::Product, $f->p->wax->public_id]])); // 45, expires in 30 days
        $order = $f->p->order([[ItemType::Product, $f->p->wax->public_id]]);
        $f->p->run(fn () => app(RedeemAtPos::class)->points($order, $f->p->owner(), 20));
        $f->pay($order); // pays 43, earns 43 on day 0

        $this->travel(10)->days();
        $f->pay($f->p->order([[ItemType::Product, $f->p->wax->public_id]])); // 45 more, expires day 40
        expect($f->account($points)->points_balance)->toBe(113); // 45 − 20 + 43 + 45

        $this->travel(21)->days(); // day 31: the day-0 credits (88) expired; 20 were spent → 68 expire
        $r = $f->p->run(fn () => app(ExpireLoyalty::class)());
        expect($r['points'])->toBe(68)->and($f->account($points)->points_balance)->toBe(45);
        expect($f->p->run(fn () => app(ExpireLoyalty::class)())['points'])->toBe(0);

        $this->travel(10)->days(); // day 41: the rest
        expect($f->p->run(fn () => app(ExpireLoyalty::class)())['points'])->toBe(45)
            ->and($f->account($points)->points_balance)->toBe(0);
    });

    it('expires rewards past their date', function () {
        $f = PerksFixture::make($this);
        $f->punchCard(['required_count' => 2, 'expiry_days' => 7]);
        $f->haircutSale();
        $f->haircutSale();
        $this->travel(8)->days();
        expect($f->p->run(fn () => app(ExpireLoyalty::class)())['rewards'])->toBe(1)
            ->and($f->p->run(fn () => LoyaltyReward::query()->sole()->status))->toBe('expired');
    });
});

describe('rules and adjustments', function () {
    it('validates rules and locks them once the program has activity', function () {
        $f = PerksFixture::make($this);
        expect(loyaltyCode(fn () => $f->punchCard(['required_count' => 1])))->toBe(ErrorCode::LoyaltyRulesInvalid)
            ->and(loyaltyCode(fn () => $f->punchCard(['reward_type' => 'free_addon', 'reward_addon_id' => null])))->toBe(ErrorCode::LoyaltyRulesInvalid);
        $card = $f->punchCard();
        $data = ['type' => 'punch_card', 'name' => ['ar' => 'ب', 'en' => 'Card'], 'is_active' => true, 'rules' => $card->rules];
        $f->p->run(fn () => app(SaveProgram::class)($card, ['rules' => ['required_count' => 6] + $card->rules] + $data)); // no activity yet: allowed
        $f->haircutSale();
        expect(loyaltyCode(fn () => $f->p->run(fn () => app(SaveProgram::class)($card->refresh(), ['rules' => ['required_count' => 8] + $card->rules] + $data))))->toBe(ErrorCode::LoyaltyRulesLocked);
        // Renaming or pausing it is still fine.
        $card->refresh();
        $f->p->run(fn () => app(SaveProgram::class)($card, ['name' => ['ar' => 'ج', 'en' => 'New name'], 'is_active' => false, 'rules' => $card->rules] + $data));
        expect($card->refresh()->is_active)->toBeFalse();
    });

    it('adjusts with a reason through the ledger, never below zero, and filling a card issues the reward', function () {
        $f = PerksFixture::make($this);
        $card = $f->punchCard();
        $tx = $f->p->run(fn () => app(AdjustBalance::class)($card, $f->p->b->customer, $f->p->owner(), 0, 5, 'Stamps from paper card'));
        expect($tx->type)->toBe('adjust')->and($tx->reason)->toBe('Stamps from paper card')
            ->and($f->p->run(fn () => LoyaltyReward::query()->count()))->toBe(1)
            ->and(loyaltyCode(fn () => $f->p->run(fn () => app(AdjustBalance::class)($card, $f->p->b->customer, $f->p->owner(), 0, -1, 'Oops'))))->toBe(ErrorCode::LoyaltyInsufficientPoints);
    });
});

describe('booking quote and checkout', function () {
    it('shows the ready reward in the booking quote and applies it when the booking is checked out', function () {
        $f = PerksFixture::make($this);
        $f->punchCard(['required_count' => 2]);
        $f->haircutSale();
        $f->haircutSale();
        $quote = $f->p->run(fn () => app(PricingService::class)->quote($f->p->b->branch, [$f->p->b->haircut], customer: $f->p->b->customer));
        expect($quote->total()->minor())->toBe(0)->and($quote->lines[0]->discountReason)->toBe('loyalty_reward');

        $booking = $f->p->run(fn () => app(CreateBooking::class)($f->p->b->branch, $f->p->b->customer, $f->p->b->haircut(), F::at('10:00'), BookingSource::Dashboard, $f->p->b->barberA, $f->p->owner()));
        expect($booking->total_amount)->toBe(0);
        $order = $f->p->run(fn () => app(OpenOrder::class)($f->p->b->branch, $f->p->owner(), booking: $booking));
        expect($order->refresh()->total_amount)->toBe(0)
            ->and($f->p->run(fn () => LoyaltyReward::query()->sole()->status))->toBe('redeemed');
    });

    it('does nothing while the salon has loyalty switched off', function () {
        $f = PerksFixture::make($this, loyalty: false);
        $card = $f->punchCard();
        $f->haircutSale();
        expect($f->account($card))->toBeNull();
        Feature::enable($f->p->b->salon, Feature::LOYALTY);
        $order = $f->p->haircutOrder();
        $f->p->run(fn () => app(AddOrderItem::class)($order, ItemType::Product, $f->p->wax->public_id));
        $f->pay($order);
        expect($f->account($card)->punches)->toBe(1);
    });
});
