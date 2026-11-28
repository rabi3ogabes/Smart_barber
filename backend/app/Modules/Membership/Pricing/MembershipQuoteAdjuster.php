<?php

namespace App\Modules\Membership\Pricing;

use App\Modules\Catalog\Contracts\PriceAdjuster;
use App\Modules\Catalog\Pricing\Quote;
use App\Modules\Catalog\Pricing\QuoteContext;
use App\Modules\Customer\Models\Customer;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Models\MembershipPlanService;
use App\Modules\Membership\Support\Memberships;
use App\Modules\Membership\Support\Terms;
use Illuminate\Database\Eloquent\Model;

/**
 * Shows membership cover in a booking quote, by today's usage: an included service with uses left
 * (within the uses per day) is free, everything else gets the plan's extras discount. Read-only —
 * the use is recorded at checkout, inside the POS transaction (ApplyMembership), where the limits
 * are checked again under a lock.
 */
final class MembershipQuoteAdjuster implements PriceAdjuster
{
    public function adjust(Quote $quote, QuoteContext $context): Quote
    {
        $customer = $context->customer;
        if (! $customer instanceof Customer || ! Memberships::enabled($customer->salon_id)) {
            return $quote;
        }
        $branchId = $context->branch->id;
        $tz = Terms::timezone($branchId);
        $today = Terms::today($tz);
        $memberships = CustomerMembership::query()->where('customer_id', $customer->id)->where('status', CustomerMembership::ACTIVE)->orderBy('id')->get();
        $plans = MembershipPlan::withTrashed()->whereIn('id', $memberships->pluck('plan_id'))->get()->keyBy('id');
        $usable = $memberships->filter(fn (CustomerMembership $cm) => Terms::usable($cm, $plans[$cm->plan_id], $branchId, $today))->values();
        if ($usable->isEmpty()) {
            return $quote;
        }
        $included = MembershipPlanService::query()->whereIn('plan_id', $usable->pluck('plan_id'))->get()->groupBy('plan_id');
        $extra = ['today' => [], 'term' => []];
        $extrasBp = (int) $usable->max(fn (CustomerMembership $cm) => $plans[$cm->plan_id]->extras_discount_bp);

        foreach ($quote->lines as $i => $line) {
            $covered = false;
            if ($line->type === 'service') {
                foreach ($usable as $cm) {
                    /** @var MembershipPlanService|null $inc */
                    $inc = ($included->get($cm->plan_id) ?? collect())->firstWhere('service_id', $line->modelId);
                    $todayUsed = Terms::usedOn($cm, $today, $tz) + ($extra['today'][$cm->id] ?? 0);
                    $termKey = $cm->id.'-'.$line->modelId;
                    if ($inc === null || $todayUsed >= $plans[$cm->plan_id]->max_uses_per_day
                        || Terms::usedInTerm($cm, $line->modelId, $today, $tz) + ($extra['term'][$termKey] ?? 0) >= $inc->allowance()) {
                        continue;
                    }
                    $extra['today'][$cm->id] = ($extra['today'][$cm->id] ?? 0) + 1;
                    $extra['term'][$termKey] = ($extra['term'][$termKey] ?? 0) + 1;
                    $quote = $quote->withLine($i, $line->withDiscount($line->unitPrice, 'membership'));
                    $covered = true;
                    break;
                }
            }
            if (! $covered && $extrasBp > 0 && in_array($line->type, ['service', 'addon', 'bundle'], true) && ($line->discount === null || $line->discount->isZero())) {
                $quote = $quote->withLine($i, $line->withDiscount($line->unitPrice->percentBp($extrasBp), 'membership_extras'));
            }
        }

        return $quote;
    }

    public function commit(Quote $quote, QuoteContext $context, Model $transaction): void
    {
        // Usage is recorded at checkout (ApplyMembership), inside the POS transaction.
    }
}
