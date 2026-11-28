<?php

namespace App\Modules\Membership\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Models\MembershipPlanService;
use Illuminate\Support\Facades\DB;

/**
 * The plan builder. A price change applies to new sales only — members keep their price snapshot.
 * Every included service is either a quantity per term or unlimited with a fair-use cap.
 */
final class SavePlan
{
    /**
     * @param  array{name: array<string, string>, description?: array<string, string>|null, price: int, period: string, extras_discount_bp: int, max_uses_per_day: int, max_pauses_per_term: int, max_pause_days: int, branch_ids?: list<int>, is_active: bool, services: list<array{service_id: int, quantity: int|null, fair_use_cap: int|null}>}  $data
     */
    public function __invoke(?MembershipPlan $plan, array $data): MembershipPlan
    {
        $ids = array_column($data['services'], 'service_id');
        if ($data['price'] <= 0 || ! array_key_exists($data['period'], MembershipPlan::PERIODS) || $data['services'] === [] || count($ids) !== count(array_unique($ids))
            || $data['extras_discount_bp'] < 0 || $data['extras_discount_bp'] > 10000 || $data['max_uses_per_day'] < 1) {
            throw new AppException(ErrorCode::MembershipPlanInvalid);
        }
        foreach ($data['services'] as $s) {
            $unlimited = $s['quantity'] === null;
            if (($unlimited && ($s['fair_use_cap'] === null || $s['fair_use_cap'] < 1)) || (! $unlimited && $s['quantity'] < 1)) {
                throw new AppException(ErrorCode::MembershipPlanInvalid);
            }
        }

        return DB::transaction(function () use ($plan, $data) {
            $plan ??= new MembershipPlan;
            $plan->fill([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'price' => $data['price'],
                'period' => $data['period'],
                'extras_discount_bp' => $data['extras_discount_bp'],
                'max_uses_per_day' => $data['max_uses_per_day'],
                'max_pauses_per_term' => $data['max_pauses_per_term'],
                'max_pause_days' => $data['max_pause_days'],
                'branch_ids' => ($data['branch_ids'] ?? []) === [] ? null : $data['branch_ids'],
                'is_active' => $data['is_active'],
            ])->save();
            MembershipPlanService::query()->where('plan_id', $plan->id)->whereNotIn('service_id', array_column($data['services'], 'service_id'))->delete();
            foreach ($data['services'] as $s) {
                MembershipPlanService::query()->updateOrCreate(
                    ['plan_id' => $plan->id, 'service_id' => $s['service_id']],
                    ['quantity' => $s['quantity'], 'fair_use_cap' => $s['quantity'] === null ? $s['fair_use_cap'] : null],
                );
            }

            return $plan;
        });
    }
}
