<?php

namespace App\Modules\HairHistory\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Tenancy\Models\Branch;
use App\Modules\Booking\Availability\AvailabilityService;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Support\LastVisit;
use App\Modules\Booking\Support\Selection;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceAddon;
use App\Modules\Catalog\Models\ServiceBundle;
use App\Modules\Customer\Models\Customer;
use App\Modules\HairHistory\Models\HairHistory;
use App\Modules\HairHistory\Support\HistoryPresenter;
use App\Modules\Staff\Models\Barber;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * "Same as last time": the last completed visit as a booking draft (same services and add-ons, the
 * same barber while bookable) plus the next free start times found by the availability engine —
 * with that barber first, any barber if they have nothing soon. The app books through the normal
 * booking endpoint, which re-prices and re-checks under the lock.
 */
final class SameAsLastTime
{
    public const SLOTS = 6;

    public const DAYS_AHEAD = 14;

    public function __construct(private readonly AvailabilityService $availability) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Customer $customer): array
    {
        $draft = LastVisit::draft($customer) ?? throw new AppException(ErrorCode::NothingToRepeat);
        $branch = Branch::query()->where('public_id', $draft['branch'])->firstOrFail();
        $selection = new Selection(
            Service::query()->whereIn('public_id', $draft['services'])->where('is_active', true)->get()->values()->all(),
            ServiceAddon::query()->whereIn('public_id', $draft['addons'])->where('is_active', true)->get()->values()->all(),
            ServiceBundle::query()->whereIn('public_id', $draft['bundles'])->where('is_active', true)->get()->values()->all(),
        );
        if ($selection->services === [] && $selection->bundles === []) {
            throw new AppException(ErrorCode::NothingToRepeat);
        }
        $barber = $draft['barber'] !== null ? Barber::query()->where('public_id', $draft['barber']['id'])->first() : null;
        $slots = $barber !== null ? $this->slots($branch, $selection, $barber) : [];
        $sameBarber = $slots !== [];
        if (! $sameBarber) {
            $slots = $this->slots($branch, $selection, null);
        }
        $booking = Booking::query()->where('public_id', $draft['booking'])->first();
        $history = $booking !== null ? HairHistory::query()->with(['hairStyle', 'beardStyle'])->where('booking_id', $booking->id)->first() : null;

        return $draft + [
            'timezone' => $branch->timezone,
            'services' => array_map(fn ($s) => $s->public_id, $selection->services),
            'addons' => array_map(fn ($s) => $s->public_id, $selection->addons),
            'bundles' => array_map(fn ($s) => $s->public_id, $selection->bundles),
            'same_barber_available' => $sameBarber,
            'hair_style' => HistoryPresenter::style($history?->hairStyle),
            'beard_style' => HistoryPresenter::style($history?->beardStyle),
            'suggested_slots' => $slots,
        ];
    }

    /**
     * The first free start times over the next days (display only).
     *
     * @return list<array{starts_at: string, date: string, time: string, barbers: list<string>}>
     */
    private function slots(Branch $branch, Selection $selection, ?Barber $barber): array
    {
        $out = [];
        $day = CarbonImmutable::now($branch->timezone)->startOfDay();
        for ($i = 0; $i < self::DAYS_AHEAD && count($out) < self::SLOTS; $i++) {
            $date = $day->addDays($i)->toDateString();
            try {
                $found = $this->availability->slots($branch, $selection, $barber, $date, true);
            } catch (Throwable) {
                return $out; // the barber no longer does one of these services: fall back to any barber
            }
            foreach ($found as $slot) {
                $out[] = ['starts_at' => $slot['starts_at'], 'date' => $date, 'time' => $slot['time'], 'barbers' => $slot['barbers']];
                if (count($out) >= self::SLOTS) {
                    break;
                }
            }
        }

        return $out;
    }
}
