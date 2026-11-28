<?php

namespace App\Modules\Pos\Http\Controllers\Api;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Core\Money\Money;
use App\Core\Tenancy\Tenancy;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Enums\OrderStatus;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderItem;
use App\Modules\Staff\Models\Barber;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * "Today's revenue (own)" for the staff app: the signed-in barber's lines on sales completed today
 * (salon time zone), net of refunded units, with tips shown apart. Computed from the database only.
 *
 * @group Staff revenue
 */
final class StaffRevenueController
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            throw new AppException(ErrorCode::Unauthenticated);
        }
        $salon = Tenancy::current() ?? throw new AppException(ErrorCode::Unauthenticated);
        $barber = Barber::query()->where('user_id', $user->id)->first();
        $day = CarbonImmutable::now($salon->timezone)->startOfDay();
        $sales = 0;
        $tips = 0;
        $services = 0;
        if ($barber !== null) {
            $orders = PosOrder::query()->whereIn('status', [OrderStatus::Completed->value, OrderStatus::PartiallyRefunded->value, OrderStatus::Refunded->value])
                ->whereBetween('completed_at', [$day->utc(), $day->addDay()->utc()])->select('id');
            foreach (PosOrderItem::query()->whereIn('pos_order_id', $orders)->where('barber_id', $barber->id)->get() as $item) {
                $kept = $item->quantity > 0 ? intdiv($item->line_total * ($item->quantity - $item->refunded_quantity), $item->quantity) : 0;
                if ($item->type === ItemType::Tip) {
                    $tips += $kept;
                } elseif ($item->type->isDiscountable()) {
                    $sales += $kept;
                    $services += $item->type === ItemType::Service ? $item->quantity - $item->refunded_quantity : 0;
                }
            }
        }

        return ApiResponse::success([
            'date' => $day->toDateString(),
            'sales' => Money::ofMinor($sales, $salon->currency),
            'tips' => Money::ofMinor($tips, $salon->currency),
            'services' => $services,
        ]);
    }
}
