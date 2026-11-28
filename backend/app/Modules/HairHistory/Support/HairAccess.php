<?php

namespace App\Modules\HairHistory\Support;

use App\Core\Authorization\Access;
use App\Core\Authorization\PermissionCatalog as P;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\Customer\Models\Customer;
use App\Modules\Staff\Models\Barber;

/**
 * Who may see or write a customer's hair history (permissions.md): managers per branch scope; a
 * barber ("own") only for customers they have served or are serving, and only on their own bookings.
 * A refusal is NOT_FOUND, so nothing reveals that the record exists.
 */
final class HairAccess
{
    public static function barberIdOf(User $user): ?int
    {
        $id = Barber::query()->where('user_id', $user->id)->value('id');

        return $id === null ? null : (int) $id;
    }

    public static function canSeeCustomer(User $user, Customer $customer, string $permission = 'hair_history.view'): bool
    {
        return match (Access::scope($user, $permission)) {
            null => false,
            P::SCOPE_OWN => ($barber = self::barberIdOf($user)) !== null
                && Booking::query()->where('customer_id', $customer->id)->where('barber_id', $barber)->exists(),
            default => true,
        };
    }

    public static function canRecordFor(User $user, Booking $booking): bool
    {
        return match (Access::scope($user, 'hair_history.record')) {
            null => false,
            P::SCOPE_OWN => $booking->barber_id === self::barberIdOf($user),
            P::SCOPE_BRANCH => Access::allowsInBranches($user, 'hair_history.record', [$booking->branch_id]),
            default => true,
        };
    }

    public static function authorizeCustomer(User $user, Customer $customer, string $permission = 'hair_history.view'): void
    {
        if (! self::canSeeCustomer($user, $customer, $permission)) {
            throw new AppException(ErrorCode::NotFound);
        }
    }
}
