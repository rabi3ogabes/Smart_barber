<?php

namespace App\Modules\Marketing\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Modules\Marketing\Models\OfferCode;
use App\Modules\Marketing\Models\OfferCodeRedemption;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderDiscount;
use App\Modules\Pos\Models\PosOrderItem;
use App\Modules\Pos\Support\OrderCalculator;
use App\Modules\Pos\Support\OrderLock;
use Illuminate\Support\Facades\DB;

/**
 * Offer codes at the till (ADR-016). Applying one adds a POS discount (source `offer_code`) on the
 * whole order or on the matching services, after checking dates, total uses (redemptions plus
 * codes sitting on other open sales) and the per-customer limit. The discount was approved when
 * the code was created, so the till's discount threshold doesn't apply. Completing the sale
 * records the redemption (append-only).
 */
final class OfferCodes
{
    public function __construct(private readonly OrderCalculator $calculator) {}

    public function apply(PosOrder $order, string $code, User $actor): PosOrder
    {
        return DB::transaction(function () use ($order, $code, $actor) {
            $order = OrderLock::draft($order);
            $offer = OfferCode::query()->where('code', mb_strtoupper(trim($code)))->lockForUpdate()->first();
            if ($offer === null || ! $offer->isLiveAt(now())) {
                throw new AppException(ErrorCode::OfferCodeInvalid);
            }
            $onOrder = PosOrderDiscount::query()->where('pos_order_id', $order->id)->where('source', 'offer_code');
            if ((clone $onOrder)->exists()) {
                throw new AppException(ErrorCode::OfferCodeInvalid); // one offer code per sale
            }
            $openElsewhere = PosOrderDiscount::query()->where('source', 'offer_code')->where('source_ref_id', $offer->id)
                ->whereIn('pos_order_id', PosOrder::query()->where('status', 'draft')->where('id', '!=', $order->id)->select('id'))->distinct()->count('pos_order_id');
            $used = OfferCodeRedemption::query()->where('offer_code_id', $offer->id)->distinct()->count('pos_order_id');
            if ($offer->max_uses !== null && $used + $openElsewhere >= $offer->max_uses) {
                throw new AppException(ErrorCode::OfferCodeUsedUp);
            }
            if ($order->customer_id === null && $offer->per_customer_limit > 0) {
                throw new AppException(ErrorCode::OfferCodeInvalid, data: ['needs_customer' => true]);
            }
            $mine = OfferCodeRedemption::query()->where('offer_code_id', $offer->id)->where('customer_id', $order->customer_id)->distinct()->count('pos_order_id');
            if ($offer->per_customer_limit > 0 && $mine >= $offer->per_customer_limit) {
                throw new AppException(ErrorCode::OfferCodeUsedUp);
            }

            $items = PosOrderItem::query()->where('pos_order_id', $order->id)->get()->filter(fn (PosOrderItem $i) => $i->type->isDiscountable());
            $targets = $offer->service_ids === null ? [null] : $items->filter(fn (PosOrderItem $i) => $i->type === ItemType::Service && in_array($i->item_id, $offer->service_ids, true))->values()->all();
            if ($targets === []) {
                throw new AppException(ErrorCode::OfferCodeInvalid);
            }
            foreach ($targets as $item) {
                PosOrderDiscount::query()->create([
                    'pos_order_id' => $order->id,
                    'pos_order_item_id' => $item?->id,
                    'source' => 'offer_code',
                    'source_ref_type' => 'offer_code',
                    'source_ref_id' => $offer->id,
                    'calc' => $offer->calc,
                    'value' => $offer->value,
                    'reason' => 'Offer '.$offer->code,
                    'applied_by' => $actor->id,
                    'approved_by' => $actor->id,
                ]);
            }

            return $this->calculator->recalculate($order);
        });
    }

    /** On a completed sale: one redemption per offer-code discount line (idempotent). */
    public function redeem(PosOrder $order): void
    {
        PosOrderDiscount::query()->where('pos_order_id', $order->id)->where('source', 'offer_code')->get()
            ->each(fn (PosOrderDiscount $d) => OfferCodeRedemption::query()->firstOrCreate(
                ['pos_order_discount_id' => $d->id],
                ['offer_code_id' => (int) $d->source_ref_id, 'customer_id' => $order->customer_id, 'pos_order_id' => $order->id, 'amount' => $d->amount],
            ));
    }
}
