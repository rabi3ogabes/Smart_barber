<?php

namespace App\Modules\Smart\Http\Controllers\Api;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Catalog\Models\Service;
use App\Modules\Customer\Models\Customer;
use App\Modules\Smart\Support\MatchingService;
use App\Modules\Smart\Support\QueuePresenter;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * "Which barber suits this booking?" — every eligible barber with a match from 0 to 100 and up to
 * three short reasons (ADR-015). A suggestion for the barber step; booking still checks everything.
 *
 * @group Customer booking
 */
final class BarberMatchController
{
    public function __invoke(Request $request, MatchingService $matching): JsonResponse
    {
        $data = $request->validate([
            'salon' => ['required', 'string'],
            'branch' => ['required', 'string', 'size:26'],
            'services' => ['required', 'array', 'min:1', 'max:10'],
            'services.*' => ['string', 'size:26'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $account = $request->user('customer');
        if (! $account instanceof CustomerAccount) {
            throw new AppException(ErrorCode::Unauthenticated);
        }
        $salon = Salon::query()->where(fn ($q) => $q->where('slug', $data['salon'])->orWhere('public_id', $data['salon']))->where('status', '!=', Salon::STATUS_CLOSED)->first()
            ?? throw new AppException(ErrorCode::NotFound);

        return Tenancy::runAs($salon, function () use ($data, $account, $matching) {
            $branch = Branch::query()->where('public_id', $data['branch'])->where('is_active', true)->first() ?? throw new AppException(ErrorCode::NotFound);
            $services = Service::query()->whereIn('public_id', $data['services'])->where('is_active', true)->get()->all();
            if (count($services) !== count(array_unique($data['services']))) {
                throw new AppException(ErrorCode::CatalogSelectionInvalid, errors: ['services' => [ErrorCode::CatalogSelectionInvalid->message()]]);
            }
            $customer = Customer::query()->where('customer_account_id', $account->id)->first();
            $now = CarbonImmutable::now();
            $from = isset($data['date']) ? CarbonImmutable::parse($data['date'], $branch->timezone)->startOfDay()->utc()->max($now) : $now;
            $to = isset($data['date']) ? CarbonImmutable::parse($data['date'], $branch->timezone)->endOfDay()->utc() : $now->setTimezone($branch->timezone)->addDays(2)->endOfDay()->utc();

            return ApiResponse::success(array_map(fn (array $m) => [
                'barber' => QueuePresenter::barber($m['barber']),
                'score' => $m['score'],
                'reasons' => $m['reasons'],
                'next_free' => $m['next_free'],
            ], $matching->rank($branch, $services, $customer, $from, $to)));
        });
    }
}
