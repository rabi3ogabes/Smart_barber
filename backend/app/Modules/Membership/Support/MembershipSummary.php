<?php

namespace App\Modules\Membership\Support;

use App\Core\Money\Money;
use App\Modules\Catalog\Models\Service;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Models\MembershipPlanService;
use App\Modules\Membership\Models\MembershipUsage;

/**
 * A membership as the dashboard, the POS and the customer app show it: the term, what is included
 * and how much of it is used — counted from the usage ledger.
 */
final class MembershipSummary
{
    /**
     * @return array<string, mixed>
     */
    public static function present(CustomerMembership $cm, ?MembershipPlan $plan = null): array
    {
        $plan ??= MembershipPlan::withTrashed()->findOrFail($cm->plan_id);
        $tz = Terms::timezone($cm->home_branch_id);
        $today = Terms::today($tz);
        $included = MembershipPlanService::query()->where('plan_id', $plan->id)->get();
        $services = Service::withTrashed()->whereIn('id', $included->pluck('service_id'))->get()->keyBy('id');

        return [
            'id' => $cm->public_id,
            'plan' => ['id' => $plan->public_id, 'name' => $plan->getTranslations('name'), 'period' => $plan->period],
            'status' => $cm->status,
            'starts_on' => $cm->starts_on->toDateString(),
            'period_starts_on' => Terms::currentStart($cm, $today)->toDateString(),
            'ends_on' => $cm->ends_on->toDateString(),
            'renew_at' => $cm->renew_at->toDateString(),
            'auto_renew' => $cm->auto_renew,
            'cancelling' => $cm->cancelled_at !== null && $cm->isLive(),
            'paused_until' => $cm->status === CustomerMembership::PAUSED ? $cm->paused_until?->toDateString() : null,
            'pauses_left' => max(0, $plan->max_pauses_per_term - $cm->pauses_used),
            'max_pause_days' => $plan->max_pause_days,
            'price' => Money::ofMinor($cm->price_snapshot, $cm->currency),
            'extras_discount_bp' => $plan->extras_discount_bp,
            'uses_today' => Terms::usedOn($cm, $today, $tz),
            'max_uses_per_day' => $plan->max_uses_per_day,
            'services' => $included->map(fn (MembershipPlanService $s) => [
                'name' => $services->get($s->service_id)?->getTranslations('name') ?? [],
                'unlimited' => $s->quantity === null,
                'allowance' => $s->allowance(),
                'used' => Terms::usedInTerm($cm, $s->service_id, $today, $tz),
            ])->values()->all(),
        ];
    }

    /**
     * Every membership of a customer, live ones first.
     *
     * @return list<array<string, mixed>>
     */
    public static function forCustomer(int $customerId): array
    {
        return CustomerMembership::query()->where('customer_id', $customerId)
            ->orderByRaw("FIELD(status, 'active', 'paused', 'cancelled', 'expired')")->orderByDesc('id')->limit(10)->get()
            ->map(fn (CustomerMembership $cm) => self::present($cm))->values()->all();
    }

    /**
     * The usage timeline of a membership (newest first).
     *
     * @return list<array<string, mixed>>
     */
    public static function timeline(CustomerMembership $cm, int $limit = 100): array
    {
        $rows = MembershipUsage::query()->where('customer_membership_id', $cm->id)->orderByDesc('used_at')->orderByDesc('id')->limit($limit)->get();
        $services = Service::withTrashed()->whereIn('id', $rows->pluck('service_id'))->get()->keyBy('id');

        return $rows->map(fn (MembershipUsage $u) => [
            'id' => $u->id,
            'type' => $u->type,
            'quantity' => $u->quantity,
            'service' => $services->get($u->service_id)?->getTranslations('name') ?? [],
            'at' => $u->used_at->toIso8601ZuluString(),
            'reversed' => $u->type === 'use' && $rows->contains('reverses_id', $u->id),
        ])->values()->all();
    }
}
