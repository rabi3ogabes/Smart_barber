<?php

namespace App\Modules\Loyalty\Http\Controllers\Api;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Features\Feature;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Customer\Models\Customer;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Loyalty\Support\LoyaltySummary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The customer app's loyalty card for one salon: running programs with their balance or punch
 * progress, ready rewards and history (memberships: GET customer/memberships). The salon comes from the
 * query, but the customer profile is found only through the signed-in account — never trusted input.
 *
 * @group Customer loyalty
 */
final class CustomerLoyaltyController
{
    public function show(Request $request): JsonResponse
    {
        $account = $request->user('customer');
        if (! $account instanceof CustomerAccount) {
            throw new AppException(ErrorCode::Unauthenticated);
        }
        $key = (string) $request->query('salon');
        $salon = Salon::query()->where(fn ($q) => $q->where('slug', $key)->orWhere('public_id', $key))->where('status', '!=', Salon::STATUS_CLOSED)->first()
            ?? throw new AppException(ErrorCode::NotFound);

        return Tenancy::runAs($salon, function () use ($salon, $account) {
            $customer = Customer::query()->where('customer_account_id', $account->id)->first();
            $loyalty = Feature::enabled($salon, Feature::LOYALTY);
            $programs = $loyalty ? LoyaltyProgram::query()->where('is_active', true)->orderBy('id')->get() : collect();

            return ApiResponse::success([
                'enabled' => $loyalty,
                'programs' => $customer === null ? [] : LoyaltySummary::for($customer->id, $programs, $salon->currency, historyLimit: 30),
            ]);
        });
    }
}
