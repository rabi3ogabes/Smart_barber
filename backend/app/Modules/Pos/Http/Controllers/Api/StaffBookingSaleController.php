<?php

namespace App\Modules\Pos\Http\Controllers\Api;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Branch;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Pos\Actions\AddOrderItem;
use App\Modules\Pos\Actions\OpenOrder;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Enums\OrderStatus;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Support\OrderPresenter;
use App\Modules\Pos\Support\PosAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * The barber's handoff from the chair to the till (staff app). The booking's sale is opened with the
 * booking's agreed prices (one sale per booking) and the barber may add a service or add-on to it —
 * priced by the server, never by the app. Whoever may take payment then checks out with the normal
 * POS endpoints; otherwise the draft waits at reception. Needs access to the booking only (a
 * barber: their own); the sale is never completed here.
 *
 * @group Staff booking sale
 */
final class StaffBookingSaleController
{
    public function open(Request $request, Booking $booking, OpenOrder $open): JsonResponse
    {
        $user = $this->guard($request, $booking);
        $order = $open(Branch::query()->findOrFail($booking->branch_id), $user, booking: $booking);

        return ApiResponse::success($this->present($order->refresh(), $user));
    }

    public function addItem(Request $request, Booking $booking, OpenOrder $open, AddOrderItem $add): JsonResponse
    {
        $user = $this->guard($request, $booking);
        $data = $request->validate(['type' => ['required', Rule::in([ItemType::Service->value, ItemType::Addon->value])], 'ref' => ['required', 'string', 'size:26']]);
        $order = DB::transaction(function () use ($booking, $user, $open, $add, $data) {
            $order = $open(Branch::query()->findOrFail($booking->branch_id), $user, booking: $booking);
            if ($order->status !== OrderStatus::Draft) {
                throw new AppException(ErrorCode::PosOrderNotDraft);
            }
            $add($order, ItemType::from($data['type']), $data['ref'], 1, $booking->barber);

            return $order;
        });

        return ApiResponse::success($this->present($order->refresh(), $user));
    }

    /**
     * @return array<string, mixed>
     */
    private function present(PosOrder $order, User $user): array
    {
        return OrderPresenter::present($order, $user) + [
            'handoff' => [
                'can_checkout' => PosAccess::allows($user, 'pos.access', $order->branch_id) && PosAccess::allows($user, 'payment.take', $order->branch_id),
            ],
        ];
    }

    private function guard(Request $request, Booking $booking): User
    {
        $user = $request->user();
        if (! $user instanceof User) {
            throw new AppException(ErrorCode::Unauthenticated);
        }
        if (! Gate::forUser($user)->allows('view', $booking)) {
            throw new AppException(ErrorCode::NotFound);
        }
        if (! in_array($booking->status, [BookingStatus::Arrived, BookingStatus::InService, BookingStatus::Completed], true)) {
            throw new AppException(ErrorCode::BookingNotStarted);
        }

        return $user;
    }
}
