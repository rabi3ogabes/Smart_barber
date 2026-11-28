<?php

namespace App\Modules\Notification\Http\Controllers\Api;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\Notification\Models\InAppNotification;
use App\Modules\Notification\Support\ConsentLedger;
use App\Modules\Notification\Support\InAppPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Staff notification centre (staff app and the dashboard bell), for the signed-in user in the
 * current salon; and recording a customer's messaging consent at the counter.
 *
 * @group Staff notifications
 */
final class StaffNotificationController
{
    public function index(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $page = $this->mine($user)->latest('id')->cursorPaginate(20);

        return ApiResponse::success(
            collect($page->items())->map(fn (InAppNotification $n) => InAppPresenter::present($n))->all(),
            meta: ['next_cursor' => $page->nextCursor()?->encode(), 'unread' => $this->mine($user)->whereNull('read_at')->count()],
        );
    }

    public function unread(Request $request): JsonResponse
    {
        return ApiResponse::success(['unread' => $this->mine($this->user($request))->whereNull('read_at')->count()]);
    }

    public function read(Request $request, string $notification): JsonResponse
    {
        $n = $this->mine($this->user($request))->where('public_id', $notification)->first() ?? throw new AppException(ErrorCode::NotFound);
        $n->read_at ??= now();
        $n->save();

        return ApiResponse::success(InAppPresenter::present($n));
    }

    public function readAll(Request $request): JsonResponse
    {
        return ApiResponse::success(['marked' => $this->mine($this->user($request))->whereNull('read_at')->update(['read_at' => now()])]);
    }

    /** The customer agreed (or declined) in person; recorded with the staff member as actor. */
    public function consent(Request $request, Customer $customer): JsonResponse
    {
        $user = $this->user($request);
        if (! Gate::forUser($user)->allows('update', $customer)) {
            throw new AppException(ErrorCode::NotFound);
        }
        $data = $request->validate([
            'channel' => ['required', Rule::in(['whatsapp', 'sms', 'email'])],
            'scope' => ['required', Rule::in(['all', 'marketing'])],
            'granted' => ['required', 'boolean'],
        ]);
        ConsentLedger::record($customer, $data['channel'], $data['scope'], (bool) $data['granted'], 'staff', $user);

        return ApiResponse::success([
            'channel' => $data['channel'],
            'all' => ConsentLedger::latest($customer->id, $data['channel'], 'all'),
            'marketing' => ConsentLedger::latest($customer->id, $data['channel'], 'marketing'),
        ]);
    }

    /** @return Builder<InAppNotification> */
    private function mine(User $user): Builder
    {
        return InAppNotification::query()->where('notifiable_type', $user->getMorphClass())->where('notifiable_id', $user->id);
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        return $user instanceof User ? $user : throw new AppException(ErrorCode::Unauthenticated);
    }
}
