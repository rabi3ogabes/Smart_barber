<?php

namespace App\Modules\Smart\Support;

use App\Core\Authorization\Access;
use App\Core\Authorization\PermissionCatalog;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Tenancy;
use App\Modules\Smart\Models\QueueEntry;
use App\Modules\Staff\Models\Barber;

/**
 * Who may see and run a branch's walk-in line. queue.view: managers and reception in their
 * branches, barbers in theirs. queue.manage "own" (barbers): call people to their own chair and
 * start or finish their own walk-ins — not assign, reorder or move other barbers' customers.
 * Refusals are 404, like every other record outside your reach.
 */
final class QueueAccess
{
    public static function view(User $user, Branch $branch): void
    {
        if (! self::inBranch($user, 'queue.view', $branch)) {
            throw new AppException(ErrorCode::NotFound);
        }
    }

    /** Full control of the line (assign, reorder, add walk-ins, call anyone). */
    public static function manage(User $user, Branch $branch): void
    {
        $scope = Access::scope($user, 'queue.manage');
        if ($scope === null || $scope === PermissionCatalog::SCOPE_OWN || ! Access::allowsInBranches($user, 'queue.manage', [$branch->id])) {
            throw new AppException(ErrorCode::NotFound);
        }
    }

    /**
     * Acting for [barber]'s chair: full managers may act for anyone in the branch; barbers only
     * for themselves (and only on entries that are theirs or unassigned).
     */
    public static function forBarber(User $user, Branch $branch, Barber $barber, ?QueueEntry $entry = null): void
    {
        $scope = Access::scope($user, 'queue.manage');
        if ($scope === PermissionCatalog::SCOPE_OWN) {
            $own = self::ownBarber($user);
            $mine = $own !== null && $own->id === $barber->id && $own->branches()->whereKey($branch->id)->exists();
            $entryOk = $entry === null || $entry->assigned_barber_id === null || $entry->assigned_barber_id === $own?->id;
            if (! $mine || ! $entryOk) {
                throw new AppException(ErrorCode::NotFound);
            }

            return;
        }
        self::manage($user, $branch);
    }

    public static function ownBarber(User $user): ?Barber
    {
        return Barber::query()->where('user_id', $user->id)->first();
    }

    public static function canManage(User $user, Branch $branch): bool
    {
        $scope = Access::scope($user, 'queue.manage');

        return $scope !== null && $scope !== PermissionCatalog::SCOPE_OWN && Access::allowsInBranches($user, 'queue.manage', [$branch->id]);
    }

    private static function inBranch(User $user, string $permission, Branch $branch): bool
    {
        if (Access::allowsInBranches($user, $permission, [$branch->id])) {
            return true;
        }
        $membership = Tenancy::membership();

        return Access::scope($user, $permission) !== null && $membership !== null && $membership->branches()->whereKey($branch->id)->exists();
    }
}
