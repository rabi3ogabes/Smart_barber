<?php

namespace App\Modules\Booking\Support;

use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Models\BookingItem;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceAddon;
use App\Modules\Catalog\Models\ServiceBundle;
use App\Modules\Customer\Models\Customer;

/**
 * "Book again" / "Same as last time": the customer's last completed visit as a ready selection
 * (same services, add-ons and bundles; the same barber while they are still bookable). Prices and
 * availability are recomputed when it is used — nothing here is a promise.
 */
final class LastVisit
{
    /**
     * @return array<string, mixed>|null
     */
    public static function draft(Customer $customer): ?array
    {
        $last = Booking::query()->where('customer_id', $customer->id)->where('status', BookingStatus::Completed)
            ->with(['items', 'barber', 'branch'])->latest('starts_at')->first();
        if ($last === null || $last->branch === null || ! $last->branch->is_active) {
            return null;
        }

        $ids = fn (string $type, string $column, string $model) => $last->items->where('type', $type)->pluck($column)->filter()
            ->map(fn ($id) => $model::query()->whereKey($id)->value('public_id'))->filter()->values()->all();
        $services = $ids('service', 'service_id', Service::class);
        $addons = $ids('addon', 'addon_id', ServiceAddon::class);
        $bundles = $ids('bundle', 'bundle_id', ServiceBundle::class);
        if ($services === [] && $bundles === []) {
            return null;
        }
        $barber = $last->barber !== null && $last->barber->is_bookable && $last->barber->trashed() === false ? $last->barber : null;

        return [
            'booking' => $last->public_id,
            'branch' => $last->branch->public_id,
            'barber' => $barber === null ? null : ['id' => $barber->public_id, 'name' => $barber->getTranslations('display_name')],
            'services' => $services,
            'addons' => $addons,
            'bundles' => $bundles,
            'names' => $last->items->map(fn (BookingItem $i) => $i->getTranslations('name'))->values(),
            'last_visit_at' => $last->starts_at->toIso8601ZuluString(),
        ];
    }
}
