<?php

namespace App\Modules\Pos\Actions;

use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Models\BookingItem;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceAddon;
use App\Modules\Catalog\Models\ServiceBundle;
use App\Modules\Customer\Models\Customer;
use App\Modules\Pos\Enums\OrderStatus;
use App\Modules\Pos\Events\PosOrderOpened;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderItem;
use App\Modules\Pos\Support\OrderCalculator;
use Illuminate\Support\Facades\DB;

/**
 * Opens a draft sale at a branch, optionally for a booking: then the lines are copied from the
 * booking's price snapshot (booking_services) with the booking's barber, so the customer pays what
 * was agreed. One order per booking: opening it again returns the existing draft or sale.
 */
final class OpenOrder
{
    public function __construct(private readonly OrderCalculator $calculator) {}

    public function __invoke(Branch $branch, User $actor, ?Customer $customer = null, ?Booking $booking = null): PosOrder
    {
        if ($booking !== null) {
            $existing = PosOrder::query()->where('booking_id', $booking->id)->where('status', '!=', OrderStatus::Void->value)->first();
            if ($existing !== null) {
                return $existing;
            }
        }
        $salon = Salon::query()->findOrFail($branch->salon_id);

        return DB::transaction(function () use ($branch, $actor, $customer, $booking, $salon) {
            $order = PosOrder::query()->create([
                'branch_id' => $booking->branch_id ?? $branch->id,
                'customer_id' => $booking->customer_id ?? $customer?->id,
                'booking_id' => $booking?->id,
                'status' => OrderStatus::Draft,
                'currency' => $salon->currency,
                'opened_by' => $actor->id,
            ]);
            if ($booking !== null && $booking->status !== BookingStatus::Cancelled) {
                $this->copyBooking($order, $booking, (int) $salon->tax_rate_bp);
                event(new PosOrderOpened($order));
            }

            return $this->calculator->recalculate($order);
        });
    }

    private function copyBooking(PosOrder $order, Booking $booking, int $salonRateBp): void
    {
        foreach ($booking->items()->get() as $i => $line) {
            /** @var BookingItem $line */
            [$type, $model] = match ($line->type) {
                'addon' => ['addon', $line->addon_id !== null ? ServiceAddon::withTrashed()->find($line->addon_id) : null],
                'bundle' => ['service', $line->bundle_id !== null ? ServiceBundle::withTrashed()->find($line->bundle_id) : null],
                default => ['service', $line->service_id !== null ? Service::withTrashed()->find($line->service_id) : null],
            };
            PosOrderItem::query()->create([
                'pos_order_id' => $order->id,
                'type' => $type,
                'item_type' => $model?->getMorphClass(),
                'item_id' => $model?->getKey(),
                'name' => $line->getTranslations('name'),
                'quantity' => 1,
                'unit_price' => $line->price,
                'tax_rate_bp' => $model !== null && $model->getAttribute('tax_class') !== null ? $model->getAttribute('tax_class')->rateBp($salonRateBp) : $salonRateBp,
                'barber_id' => $booking->barber_id,
                'sort_order' => $i,
            ]);
        }
    }
}
