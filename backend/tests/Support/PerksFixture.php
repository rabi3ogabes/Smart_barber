<?php

namespace Tests\Support;

use App\Core\Features\Feature;
use App\Modules\Catalog\Models\ServiceAddon;
use App\Modules\Loyalty\Actions\SaveProgram;
use App\Modules\Loyalty\Models\LoyaltyAccount;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Membership\Actions\SavePlan;
use App\Modules\Membership\Actions\SellAtPos;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Pos\Actions\CompletePosOrder;
use App\Modules\Pos\Actions\RefundOrderItems;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderItem;
use Tests\TestCase;

/**
 * PosFixture with loyalty and memberships switched on, plus helpers to sell, pay and refund.
 * Haircut QAR 60, beard QAR 40, wax QAR 45; prices include tax at 0 %.
 */
final class PerksFixture
{
    public PosFixture $p;

    public static function make(TestCase $test, string $slug = 'salon-a', bool $loyalty = true, bool $membership = true): self
    {
        $f = new self;
        $f->p = PosFixture::make($test, $slug);
        if ($loyalty) {
            Feature::enable($f->p->b->salon, Feature::LOYALTY);
        }
        if ($membership) {
            Feature::enable($f->p->b->salon, Feature::MEMBERSHIP);
        }

        return $f;
    }

    /**
     * @param  array<string, mixed>  $rules
     */
    public function punchCard(array $rules = []): LoyaltyProgram
    {
        return $this->p->run(fn () => app(SaveProgram::class)(null, [
            'type' => LoyaltyProgram::PUNCH_CARD, 'name' => ['ar' => 'بطاقة', 'en' => 'Buy 5, get 1 free'], 'is_active' => true,
            'rules' => $rules + ['required_count' => 5, 'eligible_service_ids' => [$this->p->b->haircut->id], 'reward_type' => 'free_service', 'reward_service_id' => $this->p->b->haircut->id, 'min_spend_amount' => 0, 'expiry_days' => 60],
        ]));
    }

    /**
     * @param  array<string, mixed>  $rules
     */
    public function pointsProgram(array $rules = []): LoyaltyProgram
    {
        return $this->p->run(fn () => app(SaveProgram::class)(null, [
            'type' => LoyaltyProgram::POINTS, 'name' => ['ar' => 'نقاط', 'en' => 'Points'], 'is_active' => true,
            'rules' => $rules + ['earn_per_unit' => 1, 'point_value' => 10, 'min_redeem' => 50, 'expiry_days' => 30],
        ]));
    }

    /**
     * @param  array<string, mixed>  $over
     */
    public function plan(array $over = []): MembershipPlan
    {
        return $this->p->run(fn () => app(SavePlan::class)(null, $over + [
            'name' => ['ar' => 'عضوية', 'en' => 'Gentleman monthly'], 'price' => 20000, 'period' => 'monthly', 'extras_discount_bp' => 1000,
            'max_uses_per_day' => 1, 'max_pauses_per_term' => 1, 'max_pause_days' => 14, 'is_active' => true,
            'services' => [['service_id' => $this->p->b->haircut->id, 'quantity' => 2, 'fair_use_cap' => null]],
        ]));
    }

    /** Sells [plan] to the fixture customer at the POS and checks out. */
    public function member(MembershipPlan $plan): CustomerMembership
    {
        $order = $this->p->order();
        $this->p->run(fn () => app(SellAtPos::class)->plan($order, $plan));
        $this->pay($order);

        return $this->p->run(fn () => CustomerMembership::query()->where('plan_id', $plan->id)->latest('id')->firstOrFail());
    }

    public function pay(PosOrder $order): PosOrder
    {
        return $this->p->run(function () use ($order) {
            $order->refresh();
            $payments = $order->dueAmount() > 0 ? [['method' => 'card', 'amount' => $order->dueAmount()]] : [];

            return app(CompletePosOrder::class)($order, $this->p->owner(), $payments);
        });
    }

    public function refund(PosOrder $order, PosOrderItem $item, int $qty = 1): PosOrder
    {
        return $this->p->run(fn () => app(RefundOrderItems::class)($order->refresh(), $this->p->owner(), [['item' => $item->refresh(), 'quantity' => $qty]], 'card', 'Changed mind'));
    }

    public function haircutSale(): PosOrder
    {
        return $this->pay($this->p->haircutOrder());
    }

    public function line(PosOrder $order, ItemType $type = ItemType::Service): PosOrderItem
    {
        return $this->p->run(fn () => PosOrderItem::query()->where('pos_order_id', $order->id)->where('type', $type->value)->orderBy('id')->firstOrFail());
    }

    public function account(LoyaltyProgram $program): ?LoyaltyAccount
    {
        return $this->p->run(fn () => LoyaltyAccount::query()->where('program_id', $program->id)->where('customer_id', $this->p->b->customer->id)->first());
    }

    public function addon(): ServiceAddon
    {
        return $this->p->run(function () {
            $addon = ServiceAddon::query()->create(['name' => ['ar' => 'غسيل', 'en' => 'Wash'], 'price' => 1500, 'extra_minutes' => 10]);
            $addon->syncServices([$this->p->b->haircut->id]);

            return $addon;
        });
    }
}
