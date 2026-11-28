<?php

namespace App\Modules\Smart\Http\Controllers\Api;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Features\Feature;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Catalog\Models\Service;
use App\Modules\Customer\Actions\FindOrCreateCustomer;
use App\Modules\Customer\Models\Customer;
use App\Modules\Smart\Actions\ManageQueue;
use App\Modules\Smart\Models\QueueEntry;
use App\Modules\Smart\Support\CustomerContext;
use App\Modules\Smart\Support\QueueEstimator;
use App\Modules\Smart\Support\QueuePresenter;
use App\Modules\Staff\Models\Barber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The walk-in queue in the customer app (feature `smart_queue`): the wait at each branch, join
 * with services (and optionally a barber), my live place and estimate, and leave.
 *
 * @group Customer queue
 */
final class CustomerQueueController
{
    public function show(Request $request, QueueEstimator $estimator): JsonResponse
    {
        return CustomerContext::run($request, Feature::SMART_QUEUE, function (Salon $salon, ?Customer $customer) use ($estimator) {
            $entry = $customer === null ? null : QueueEntry::query()->where('customer_id', $customer->id)->whereIn('status', QueueEntry::OPEN)->latest('id')->first();

            return ApiResponse::success([
                'entry' => $entry === null ? null : QueuePresenter::forCustomer($entry, self::ahead($entry)),
                'branches' => Branch::query()->where('is_active', true)->orderBy('id')->get()->map(fn (Branch $b) => [
                    'id' => $b->public_id,
                    'name' => $b->getTranslations('name'),
                    'waiting' => QueueEntry::query()->where('branch_id', $b->id)->where('status', QueueEntry::WAITING)->count(),
                    'wait_minutes' => $estimator->waitForNewcomer($b, [], 30),
                ])->values()->all(),
            ]);
        });
    }

    /** The estimated wait if I joined now with these services. */
    public function estimate(Request $request, QueueEstimator $estimator): JsonResponse
    {
        $data = $request->validate(['branch' => ['required', 'string', 'size:26'], 'services' => ['required', 'array', 'min:1', 'max:5'], 'services.*' => ['string', 'size:26']]);

        return CustomerContext::run($request, Feature::SMART_QUEUE, function () use ($data, $estimator) {
            $branch = Branch::query()->where('public_id', $data['branch'])->where('is_active', true)->first() ?? throw new AppException(ErrorCode::NotFound);
            $services = Service::query()->whereIn('public_id', $data['services'])->where('is_active', true)->get();
            $wait = $estimator->waitForNewcomer($branch, $services->pluck('id')->all(), (int) $services->sum(fn (Service $s) => $s->duration_minutes + $s->buffer_minutes));

            return ApiResponse::success([
                'wait_minutes' => $wait,
                'waiting' => QueueEntry::query()->where('branch_id', $branch->id)->where('status', QueueEntry::WAITING)->count(),
            ]);
        });
    }

    public function join(Request $request, ManageQueue $queue, FindOrCreateCustomer $find): JsonResponse
    {
        $data = $request->validate([
            'branch' => ['required', 'string', 'size:26'],
            'services' => ['required', 'array', 'min:1', 'max:5'],
            'services.*' => ['string', 'size:26'],
            'barber' => ['nullable', 'string', 'size:26'],
        ]);

        return CustomerContext::run($request, Feature::SMART_QUEUE, function (Salon $salon, ?Customer $customer, CustomerAccount $account) use ($data, $queue, $find) {
            $branch = Branch::query()->where('public_id', $data['branch'])->where('is_active', true)->first() ?? throw new AppException(ErrorCode::NotFound);
            $services = Service::query()->whereIn('public_id', $data['services'])->pluck('id')->all();
            if (count($services) !== count(array_unique($data['services']))) {
                throw new AppException(ErrorCode::CatalogSelectionInvalid, errors: ['services' => [ErrorCode::CatalogSelectionInvalid->message()]]);
            }
            $barber = empty($data['barber']) ? null : (Barber::query()->where('public_id', $data['barber'])->first() ?? throw new AppException(ErrorCode::BarberNotEligible));
            $customer ??= $find($account->phone, $account->name ?? '', 'app', $account);
            $entry = $queue->join($branch, $customer, array_map('intval', $services), $barber, 'app');

            return ApiResponse::success(QueuePresenter::forCustomer($entry, self::ahead($entry)), status: 201);
        });
    }

    public function leave(Request $request, string $entry, ManageQueue $queue): JsonResponse
    {
        return CustomerContext::run($request, Feature::SMART_QUEUE, function (Salon $salon, ?Customer $customer) use ($entry, $queue) {
            $model = $customer === null ? null : QueueEntry::query()->where('customer_id', $customer->id)->where('public_id', $entry)->first();
            if ($model === null) {
                throw new AppException(ErrorCode::NotFound);
            }

            return ApiResponse::success(QueuePresenter::forCustomer($queue->leave($model), 0));
        });
    }

    /** People still waiting in front of [e] (0 once called). */
    public static function ahead(QueueEntry $e): int
    {
        return $e->status === QueueEntry::WAITING ? max(0, $e->position - 1) : 0;
    }
}
