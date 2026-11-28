<?php

namespace App\Modules\Smart\Http\Controllers\Api;

use App\Core\Authorization\Access;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Features\Feature;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Core\Support\PhoneNumber;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Tenancy;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Catalog\Models\Service;
use App\Modules\Customer\Actions\FindOrCreateCustomer;
use App\Modules\Smart\Actions\ManageQueue;
use App\Modules\Smart\Models\QueueEntry;
use App\Modules\Smart\Support\QueueAccess;
use App\Modules\Smart\Support\QueueEstimator;
use App\Modules\Smart\Support\QueuePresenter;
use App\Modules\Staff\Models\Barber;
use App\Modules\Staff\Schedule\ScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The walk-in board for the staff app and the dashboard (feature `smart_queue`): the line with
 * estimates and the barber each walk-in is likely to get, who is free, and the actions — add a
 * walk-in, call next, call, assign, start, finish, mark as left, move with a reason.
 *
 * @group Staff queue
 */
final class StaffQueueController
{
    public function __construct(private readonly ManageQueue $queue, private readonly QueueEstimator $estimator) {}

    public function board(Request $request, ScheduleService $schedules): JsonResponse
    {
        $user = $this->user($request);
        $id = (string) $request->query('branch', '');
        // Without a branch: the first one this user can see.
        $branch = $id !== '' ? $this->branch($id) : (Access::visibleBranches($user)->first() ?? throw new AppException(ErrorCode::NotFound));
        QueueAccess::view($user, $branch);

        return ApiResponse::success(self::boardData($branch, $user, $this->estimator, $schedules));
    }

    /**
     * @return array<string, mixed>
     */
    public static function boardData(Branch $branch, User $user, QueueEstimator $estimator, ScheduleService $schedules): array
    {
        $now = CarbonImmutable::now();
        $open = $estimator->ordered($branch);
        $likely = $estimator->simulate($branch, $open, $now);
        $today = $now->setTimezone($branch->timezone)->toDateString();
        $barbers = Barber::query()->where('is_bookable', true)->whereHas('branches', fn ($q) => $q->whereKey($branch->id))
            ->whereHas('membership', fn ($q) => $q->where('status', 'active'))->orderBy('sort_order')->orderBy('id')->get()
            ->filter(fn (Barber $b) => collect($schedules->workingIntervals($b, $branch, $today, $today))->contains(fn ($i) => $i->end->greaterThan($now)))
            ->map(function (Barber $b) use ($now) {
                $current = Booking::query()->where('barber_id', $b->id)->whereIn('status', BookingStatus::ACTIVE)
                    ->where('starts_at', '<=', $now)->where('blocked_until', '>', $now)->orderByDesc('starts_at')->first();

                return QueuePresenter::barber($b) + [
                    'busy_until' => $current === null ? null : CarbonImmutable::instance($current->blocked_until)->toIso8601ZuluString(),
                    'in_service' => $current?->status === BookingStatus::InService,
                ];
            })->values()->all();
        $own = QueueAccess::ownBarber($user);

        return [
            'branch' => ['id' => $branch->public_id, 'name' => $branch->getTranslations('name'), 'timezone' => $branch->timezone],
            'entries' => $open->map(fn (QueueEntry $e) => QueuePresenter::forStaff($e, $likely[$e->id] ?? null))->values()->all(),
            'barbers' => $barbers,
            'can' => ['manage' => QueueAccess::canManage($user, $branch), 'own_barber' => $own?->public_id],
        ];
    }

    /** Reception adds a walk-in (name and phone), optionally with a barber and a priority. */
    public function store(Request $request, FindOrCreateCustomer $find): JsonResponse
    {
        $user = $this->user($request);
        $data = $request->validate([
            'branch' => ['required', 'string', 'size:26'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'services' => ['required', 'array', 'min:1', 'max:5'],
            'services.*' => ['string', 'size:26'],
            'barber' => ['nullable', 'string', 'size:26'],
            'priority' => ['nullable', Rule::in(QueueEntry::PRIORITIES)],
        ]);
        $branch = $this->branch($data['branch']);
        QueueAccess::manage($user, $branch);
        $phone = PhoneNumber::normalize($data['phone']) ?? throw new AppException(ErrorCode::ValidationFailed, errors: ['phone' => [__('validation.regex', ['attribute' => 'phone'])]]);
        $services = Service::query()->whereIn('public_id', $data['services'])->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (count($services) !== count(array_unique($data['services']))) {
            throw new AppException(ErrorCode::CatalogSelectionInvalid, errors: ['services' => [ErrorCode::CatalogSelectionInvalid->message()]]);
        }
        $customer = $find($phone, $data['name'], 'walk_in');
        $entry = $this->queue->join($branch, $customer, $services, $this->barber($data['barber'] ?? null), 'reception', $data['priority'] ?? 'normal', $data['name']);

        return ApiResponse::success(QueuePresenter::forStaff($entry), status: 201);
    }

    public function callNext(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $data = $request->validate(['branch' => ['required', 'string', 'size:26'], 'barber' => ['nullable', 'string', 'size:26']]);
        $branch = $this->branch($data['branch']);
        $barber = $this->barber($data['barber'] ?? null) ?? QueueAccess::ownBarber($user) ?? throw new AppException(ErrorCode::BarberNotEligible);
        QueueAccess::forBarber($user, $branch, $barber);
        $entry = $this->queue->callNext($branch, $barber);

        return ApiResponse::success($entry === null ? null : QueuePresenter::forStaff($entry));
    }

    public function call(Request $request, string $entry): JsonResponse
    {
        $user = $this->user($request);
        [$model, $branch] = $this->entry($entry);
        $barber = $this->barber((string) $request->input('barber', '')) ?? QueueAccess::ownBarber($user) ?? throw new AppException(ErrorCode::BarberNotEligible);
        QueueAccess::forBarber($user, $branch, $barber, $model);

        return ApiResponse::success(QueuePresenter::forStaff($this->queue->call($model, $barber)));
    }

    public function assign(Request $request, string $entry): JsonResponse
    {
        $user = $this->user($request);
        [$model, $branch] = $this->entry($entry);
        QueueAccess::manage($user, $branch);

        return ApiResponse::success(QueuePresenter::forStaff($this->queue->assign($model, $this->barber($request->input('barber')))));
    }

    public function start(Request $request, string $entry): JsonResponse
    {
        $user = $this->user($request);
        [$model, $branch] = $this->entry($entry);
        $barber = $model->assigned_barber_id === null ? null : Barber::query()->find($model->assigned_barber_id);
        if ($barber === null) {
            throw new AppException(ErrorCode::BarberNotEligible);
        }
        QueueAccess::forBarber($user, $branch, $barber, $model);

        return ApiResponse::success(QueuePresenter::forStaff($this->queue->start($model, $user)));
    }

    public function finish(Request $request, string $entry): JsonResponse
    {
        $user = $this->user($request);
        [$model, $branch] = $this->entry($entry);
        $barber = Barber::query()->find($model->assigned_barber_id) ?? throw new AppException(ErrorCode::QueueInvalidTransition);
        QueueAccess::forBarber($user, $branch, $barber, $model);

        return ApiResponse::success(QueuePresenter::forStaff($this->queue->finish($model, $user)));
    }

    /** The walk-in left without being served. */
    public function left(Request $request, string $entry): JsonResponse
    {
        $user = $this->user($request);
        [$model, $branch] = $this->entry($entry);
        QueueAccess::manage($user, $branch);

        return ApiResponse::success(QueuePresenter::forStaff($this->queue->leave($model)));
    }

    public function reorder(Request $request, string $entry): JsonResponse
    {
        $user = $this->user($request);
        $data = $request->validate(['position' => ['required', 'integer', 'min:1'], 'reason' => ['required', 'string', 'min:3', 'max:190']]);
        [$model, $branch] = $this->entry($entry);
        QueueAccess::manage($user, $branch);

        return ApiResponse::success(QueuePresenter::forStaff($this->queue->reorder($model, (int) $data['position'], $data['reason'], $user)));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        $user instanceof User || throw new AppException(ErrorCode::Unauthenticated);
        $salon = Tenancy::current() ?? throw new AppException(ErrorCode::NotFound);
        if (! Feature::enabled($salon, Feature::SMART_QUEUE)) {
            throw new AppException(ErrorCode::FeatureNotAvailable);
        }

        return $user;
    }

    private function branch(string $id): Branch
    {
        return Branch::query()->where('public_id', $id)->first() ?? throw new AppException(ErrorCode::NotFound);
    }

    private function barber(mixed $id): ?Barber
    {
        if (! is_string($id) || $id === '') {
            return null;
        }

        return Barber::query()->where('public_id', $id)->first() ?? throw new AppException(ErrorCode::BarberNotEligible);
    }

    /**
     * @return array{0: QueueEntry, 1: Branch}
     */
    private function entry(string $id): array
    {
        $entry = QueueEntry::query()->where('public_id', $id)->first() ?? throw new AppException(ErrorCode::NotFound);

        return [$entry, Branch::query()->findOrFail($entry->branch_id)];
    }
}
