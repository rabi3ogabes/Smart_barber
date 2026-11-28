<?php

namespace App\Modules\Loyalty\Http\Controllers;

use App\Core\Authorization\Access;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Tenancy;
use App\Modules\Customer\Models\Customer;
use App\Modules\Loyalty\Actions\RedeemAtPos;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Loyalty\Models\LoyaltyReward;
use App\Modules\Loyalty\Support\LoyaltyPrograms;
use App\Modules\Loyalty\Support\LoyaltySummary;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Support\OrderPresenter;
use App\Modules\Pos\Support\PosAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Loyalty at the till (dashboard POS and staff app): what the sale's customer has, and spending it.
 * Spending needs `pos.access` in the branch and an Idempotency-Key (rule 6).
 *
 * @group POS loyalty
 */
final class PosLoyaltyController
{
    public function show(Request $request, PosOrder $order): JsonResponse
    {
        $this->editor($request, $order);
        $programs = LoyaltyPrograms::at($order->branch_id);

        return ApiResponse::success($order->customer_id === null ? [] : LoyaltySummary::for($order->customer_id, $programs, $order->currency, historyLimit: 0));
    }

    /** The customer card's loyalty status in the staff app (Phase 8). */
    public function customer(Request $request, Customer $customer): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User || Access::scope($user, 'loyalty.view') === null) {
            throw new AppException(ErrorCode::NotFound);
        }
        $programs = LoyaltyProgram::query()->where('is_active', true)->orderBy('id')->get();

        return ApiResponse::success(LoyaltySummary::for($customer->id, $programs, (string) (Tenancy::current()->currency ?? 'QAR'), historyLimit: 0));
    }

    public function points(Request $request, PosOrder $order, RedeemAtPos $redeem): JsonResponse
    {
        $user = $this->editor($request, $order);
        $data = $request->validate(['points' => ['required', 'integer', 'min:1', 'max:10000000']]);
        $redeem->points($order, $user, (int) $data['points']);

        return ApiResponse::success(OrderPresenter::present($order->refresh(), $user));
    }

    public function reward(Request $request, PosOrder $order, string $reward, RedeemAtPos $redeem): JsonResponse
    {
        $user = $this->editor($request, $order);
        $model = LoyaltyReward::query()->where('public_id', $reward)->first() ?? throw new AppException(ErrorCode::LoyaltyRewardUnavailable);
        $redeem->reward($order, $user, $model);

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
