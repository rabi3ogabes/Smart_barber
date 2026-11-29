<?php

namespace App\Modules\Membership\Http\Controllers\Api;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Features\Feature;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Customer\Models\Customer;
use App\Modules\Membership\Support\MembershipSummary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The customer's memberships at one salon (term, what's included and used). The profile is found
 * through the signed-in account only.
 *
 * @group Customer memberships
 */
final class CustomerMembershipController
{
    public function index(Request $request): JsonResponse
    {
        $account = $request->user('customer');
        if (! $account instanceof CustomerAccount) {
            throw new AppException(ErrorCode::Unauthenticated);
        }
        $key = (string) $request->query('salon');
        $salon = Salon::query()->where(fn ($q) => $q->where('slug', $key)->orWhere('public_id', $key))->where('status', '!=', Salon::STATUS_CLOSED)->first()
            ?? throw new AppException(ErrorCode::NotFound);

        return Tenancy::runAs($salon, function () use ($salon, $account) {
            $enabled = Feature::enabled($salon, Feature::MEMBERSHIP);
            $customer = Customer::query()->where('customer_account_id', $account->id)->first();

            return ApiResponse::success([
                'enabled' => $enabled,
                'memberships' => $enabled && $customer !== null ? MembershipSummary::forCustomer($customer->id) : [],
            ]);
        });
    }
}
