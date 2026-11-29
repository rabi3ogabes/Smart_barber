<?php

namespace App\Modules\Smart\Support;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Features\Feature;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Customer\Models\Customer;
use Illuminate\Http\Request;

/**
 * Customer-app requests for a salon (`salon` = slug or id): the salon must be active and have
 * [feature]; the customer profile comes from the signed-in account only, never from the client.
 */
final class CustomerContext
{
    /**
     * @template T
     *
     * @param  callable(Salon, Customer|null, CustomerAccount): T  $work
     * @return T
     */
    public static function run(Request $request, string $feature, callable $work): mixed
    {
        $account = $request->user('customer');
        if (! $account instanceof CustomerAccount) {
            throw new AppException(ErrorCode::Unauthenticated);
        }
        $key = (string) $request->query('salon', (string) $request->input('salon', ''));
        $salon = Salon::query()->where(fn ($q) => $q->where('slug', $key)->orWhere('public_id', $key))->where('status', '!=', Salon::STATUS_CLOSED)->first()
            ?? throw new AppException(ErrorCode::NotFound);
        if (! Feature::enabled($salon, $feature)) {
            throw new AppException(ErrorCode::FeatureNotAvailable);
        }

        return Tenancy::runAs($salon, fn () => $work($salon, Customer::query()->where('customer_account_id', $account->id)->first(), $account));
    }
}
