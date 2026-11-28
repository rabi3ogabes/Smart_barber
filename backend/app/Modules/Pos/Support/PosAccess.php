<?php

namespace App\Modules\Pos\Support;

use App\Core\Authorization\Access;
use App\Core\Authorization\PermissionCatalog as P;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Staff\Models\Barber;

/**
 * POS permission checks by branch (permissions.md → POS). Scope "own" (barbers) applies only when the
 * salon turned on barber checkout, and then only at the barber's branches.
 */
final class PosAccess
{
    public static function allows(User $user, string $permission, int $branchId): bool
    {
        return match (Access::scope($user, $permission)) {
            P::SCOPE_ALL => true,
            P::SCOPE_BRANCH => Access::allowsInBranches($user, $permission, [$branchId]),
            P::SCOPE_OWN => self::barberCheckout() && Barber::query()->where('user_id', $user->id)->whereHas('branches', fn ($q) => $q->whereKey($branchId))->exists(),
            default => false,
        };
    }

    public static function authorize(User $user, string $permission, int $branchId): void
    {
        if (! self::allows($user, $permission, $branchId)) {
            throw new AppException(ErrorCode::Forbidden);
        }
    }

    /** Orders outside the user's POS branches are "not found". */
    public static function visible(User $user, PosOrder $order): PosOrder
    {
        if (! self::allows($user, 'pos.access', $order->branch_id) && ! self::allows($user, 'invoice.view', $order->branch_id)) {
            throw new AppException(ErrorCode::NotFound);
        }

        return $order;
    }

    private static function barberCheckout(): bool
    {
        $salon = Tenancy::current();

        return $salon instanceof Salon && PosSettings::barberCheckout($salon);
    }
}
