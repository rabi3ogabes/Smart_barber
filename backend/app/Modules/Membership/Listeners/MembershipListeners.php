<?php

namespace App\Modules\Membership\Listeners;

use App\Core\Exceptions\AppException;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Membership\Actions\ApplyMembership;
use App\Modules\Membership\Actions\FulfilMembershipSale;
use App\Modules\Membership\Actions\ReleaseUsage;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Membership\Models\MembershipCharge;
use App\Modules\Membership\Models\MembershipUsage;
use App\Modules\Membership\Support\Memberships;
use App\Modules\Membership\Support\Terms;
use App\Modules\Payment\Enums\PaymentKind;
use App\Modules\Payment\Events\PaymentFailed;
use App\Modules\Payment\Events\PaymentSucceeded;
use App\Modules\Payment\Models\Payment;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Events\PosDiscountRemoved;
use App\Modules\Pos\Events\PosOrderCompleting;
use App\Modules\Pos\Events\PosOrderOpened;
use App\Modules\Pos\Events\PosOrderRefunded;
use App\Modules\Pos\Events\PosOrderVoided;
use App\Modules\Pos\Models\PosOrderDiscount;
use App\Modules\Pos\Models\PosOrderItem;
use Illuminate\Support\Facades\DB;

/**
 * Wires memberships to the POS and payment events. Sync events (completing, discount removed,
 * voided) run inside the POS transaction; after-commit ones work inside the order's salon.
 */
final class MembershipListeners
{
    public function __construct(
        private readonly FulfilMembershipSale $fulfil,
        private readonly ReleaseUsage $release,
        private readonly ApplyMembership $apply,
    ) {}

    public function completing(PosOrderCompleting $event): void
    {
        ($this->fulfil)($event->order);
    }

    public function discountRemoved(PosDiscountRemoved $event): void
    {
        if ($event->discount['source'] === 'membership' && $event->discount['source_ref_type'] === 'membership_usage' && $event->discount['source_ref_id'] !== null) {
            ($this->release)($event->discount['source_ref_id']);
        }
    }

    public function voided(PosOrderVoided $event): void
    {
        foreach (PosOrderDiscount::query()->where('pos_order_id', $event->order->id)->where('source', 'membership')->where('source_ref_type', 'membership_usage')->pluck('source_ref_id') as $id) {
            ($this->release)((int) $id);
        }
    }

    /**
     * A covered line refunded in full gives its use back; a refunded membership (or renewal) line
     * cancels the membership at once — the money went back, so the access ends.
     */
    public function refunded(PosOrderRefunded $event): void
    {
        $this->inSalon($event->order->salon_id, function () use ($event) {
            DB::transaction(function () use ($event) {
                $items = PosOrderItem::query()->where('pos_order_id', $event->order->id)->get()->filter(fn (PosOrderItem $i) => $i->quantity > 0 && $i->refunded_quantity >= $i->quantity);
                foreach (MembershipUsage::query()->whereIn('pos_order_item_id', $items->pluck('id'))->where('type', 'use')->pluck('id') as $id) {
                    ($this->release)((int) $id);
                }
                foreach ($items->where('type', ItemType::Membership) as $line) {
                    $cmId = $line->item_type === 'customer_membership' ? $line->item_id
                        : MembershipCharge::query()->where('pos_order_id', $event->order->id)->where('kind', 'purchase')->value('customer_membership_id');
                    $cm = $cmId !== null ? CustomerMembership::query()->whereKey($cmId)->lockForUpdate()->first() : null;
                    if ($cm !== null && $cm->isLive()) {
                        $cm->forceFill(['status' => CustomerMembership::CANCELLED, 'cancelled_at' => now(), 'auto_renew' => false])->save();
                    }
                }
            });
        });
    }

    /** A booking checkout: apply the membership the quote showed. Best effort. */
    public function opened(PosOrderOpened $event): void
    {
        $this->inSalon($event->order->salon_id, function () use ($event) {
            $order = $event->order->refresh();
            $actor = User::query()->find($order->opened_by);
            if ($order->customer_id === null || $actor === null || ! Memberships::enabled($order->salon_id)
                || ! CustomerMembership::query()->where('customer_id', $order->customer_id)->where('status', CustomerMembership::ACTIVE)->exists()) {
                return;
            }
            try {
                ($this->apply)($order, $actor);
            } catch (AppException) {
                // Nothing applicable any more (limits reached since the booking): sell at full price.
            }
        });
    }

    /** A recurring renewal charge succeeded: pay the next term. */
    public function paymentSucceeded(PaymentSucceeded $event): void
    {
        $this->settle($event->payment, true);
    }

    public function paymentFailed(PaymentFailed $event): void
    {
        $this->settle($event->payment, false);
    }

    private function settle(Payment $payment, bool $succeeded): void
    {
        if ($payment->kind !== PaymentKind::Payment || $payment->payable_type !== (new MembershipCharge)->getMorphClass()) {
            return;
        }
        $this->inSalon($payment->salon_id, function () use ($payment, $succeeded) {
            DB::transaction(function () use ($payment, $succeeded) {
                $charge = MembershipCharge::query()->whereKey($payment->payable_id)->lockForUpdate()->first();
                if ($charge === null || $charge->status !== 'pending' || $charge->customer_membership_id === null) {
                    return;
                }
                $charge->payment_id = $payment->id;
                if (! $succeeded) {
                    $charge->forceFill(['status' => 'failed'])->save();

                    return;
                }
                $cm = CustomerMembership::query()->whereKey($charge->customer_membership_id)->lockForUpdate()->firstOrFail();
                Memberships::extend($cm, $charge, Terms::today(Terms::timezone($cm->home_branch_id)));
            });
        });
    }

    private function inSalon(int $salonId, callable $work): void
    {
        $salon = Salon::query()->find($salonId);
        if ($salon !== null) {
            Tenancy::runAs($salon, $work);
        }
    }
}
