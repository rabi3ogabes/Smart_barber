<?php

namespace App\Modules\HairHistory\Support;

use App\Core\Authorization\Access;
use App\Core\Identity\Models\User;
use App\Core\Money\Money;
use App\Core\Tenancy\Tenancy;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Customer\Models\Customer;
use App\Modules\HairHistory\Models\FavouriteStyle;
use App\Modules\HairHistory\Models\HaircutStyle;
use App\Modules\HairHistory\Models\HairHistory;
use App\Modules\HairHistory\Models\PhotoConsent;
use App\Modules\Staff\Models\Barber;

/**
 * The customer card a barber opens before the cut: visits, last visit and style (with photos when
 * allowed and consented), favourite styles, preferred barber, notes. Loyalty status comes from the
 * Loyalty module's own endpoint. Contact details follow `customer.contact.view`; private notes
 * follow `customer.notes.private`; photos follow `hair_history.photos.view`.
 */
final class CustomerCard
{
    /**
     * @return array<string, mixed>
     */
    public static function build(Customer $customer, User $viewer): array
    {
        $canPhotos = HairAccess::canSeeCustomer($viewer, $customer, 'hair_history.photos.view');
        $last = HairHistory::query()->with(['hairStyle', 'beardStyle', 'barber', 'booking', 'photos.media'])
            ->where('customer_id', $customer->id)->latest('created_at')->latest('id')->first();
        $lastVisit = Booking::query()->with(['barber', 'items'])->where('customer_id', $customer->id)
            ->where('status', BookingStatus::Completed)->latest('starts_at')->first();
        $favourites = HaircutStyle::query()->whereIn('id', FavouriteStyle::query()->where('customer_id', $customer->id)->select('haircut_style_id'))->get();
        $preferred = $customer->preferred_barber_id !== null ? Barber::withTrashed()->find($customer->preferred_barber_id) : null;
        $currency = (string) (Tenancy::current()->currency ?? 'QAR');

        return [
            'id' => $customer->public_id,
            'name' => $customer->name,
            'phone' => Access::scope($viewer, 'customer.contact.view') !== null ? $customer->phone : $customer->maskedPhone(),
            'visits' => $customer->visits_count,
            'no_shows' => $customer->no_show_count,
            'first_visit_at' => $customer->first_visit_at?->toIso8601ZuluString(),
            'last_visit' => $lastVisit === null ? null : [
                'at' => $lastVisit->starts_at->toIso8601ZuluString(),
                'barber' => $lastVisit->barber?->getTranslations('display_name'),
                'services' => $lastVisit->items->map(fn ($i) => $i->getTranslations('name'))->values()->all(),
                'total' => Money::ofMinor($lastVisit->total_amount, $lastVisit->currency),
            ],
            'last_style' => $last === null ? null : HistoryPresenter::forStaff($last, $canPhotos, Access::scope($viewer, 'customer.notes.private') !== null),
            'favourite_styles' => $favourites->map(fn (HaircutStyle $s) => HistoryPresenter::style($s))->values()->all(),
            'preferred_barber' => $preferred?->getTranslations('display_name'),
            'notes' => Access::scope($viewer, 'customer.notes.private') !== null ? $customer->internal_notes : null,
            'tags' => $customer->tags ?? [],
            'balance_owed' => Money::ofMinor($customer->balanceOwed(), $currency),
            'photo_consent' => PhotoConsent::currentGrant($customer->id) !== null,
        ];
    }
}
