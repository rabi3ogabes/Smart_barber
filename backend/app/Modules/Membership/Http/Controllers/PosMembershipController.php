<?php

namespace App\Modules\Membership\Http\Controllers;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Modules\Membership\Actions\ApplyMembership;
use App\Modules\Membership\Actions\SellAtPos;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Support\MembershipSummary;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Support\OrderPresenter;
use App\Modules\Pos\Support\PosAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Memberships at the till: what the sale's customer holds, applying it (usage recorded under lock),
 * and selling or renewing one (`membership.sell`). Writes need an Idempotency-Key.
 *
 * @group POS memberships
 */
final class PosMembershipController
{
    public function show(Request $request, PosOrder $order): JsonResponse
    {
        $user = $this->editor($request, $order);

        // Plans the customer could buy now: on sale here, and not one they already hold.
        $held = $order->customer_id === null ? collect() : CustomerMembership::query()->where('customer_id', $order->customer_id)
            ->whereIn('status', [CustomerMembership::ACTIVE, CustomerMembership::PAUSED])->pluck('plan_id');

        return ApiResponse::success([
            'memberships' => $order->customer_id === null ? [] : MembershipSummary::forCustomer($order->customer_id),
            'plans' => PosAccess::allows($user, 'membership.sell', $order->branch_id)
                ? MembershipPlan::query()->where('is_active', true)->whereNotIn('id', $held)->orderBy('price')->get()->filter(fn (MembershipPlan $p) => $p->appliesAt($order->branch_id))
                    ->map(fn (MembershipPlan $p) => ['id' => $p->public_id, 'name' => $p->getTranslations('name'), 'period' => $p->period, 'price' => $p->priceIn($order->currency)])->values()->all()
                : [],
        ]);
    }

    public function apply(Request $request, PosOrder $order, ApplyMembership $apply): JsonResponse
    {
        $user = $this->editor($request, $order);
        $result = $apply($order, $user);

        return ApiResponse::success(OrderPresenter::present($order->refresh(), $user) + [
            'membership' => ['covered' => $result->covered, 'limited' => $result->limited?->value, 'limited_message' => $result->limited?->message()],
        ]);
    }

    public function sell(Request $request, PosOrder $order, SellAtPos $sell): JsonResponse
    {
        $user = $this->editor($request, $order);
        PosAccess::authorize($user, 'membership.sell', $order->branch_id);
        $data = $request->validate(['plan' => ['nullable', 'string', 'size:26'], 'membership' => ['nullable', 'string', 'size:26']]);
        if (isset($data['membership'])) {
            $sell->renewal($order, CustomerMembership::query()->where('public_id', $data['membership'])->first() ?? throw new AppException(ErrorCode::NotFound));
        } else {
            $sell->plan($order, MembershipPlan::query()->where('public_id', (string) ($data['plan'] ?? ''))->first() ?? throw new AppException(ErrorCode::MembershipPlanInvalid));
        }

        return ApiResponse::success(OrderPresenter::present($order->refresh(), $user));
    }

    private function editor(Request $request, PosOrder $order): User
    {
        $user = $request->user();
        if (! $user instanceof User) {
            throw new AppException(ErrorCode::Unauthenticated);
        }
        PosAccess::visible($user, $order);
        PosAccess::authorize($user, 'pos.access', $order->branch_id);

        return $user;
    }
}
