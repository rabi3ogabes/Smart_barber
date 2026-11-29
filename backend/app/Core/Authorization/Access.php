<?php

namespace App\Core\Authorization;

use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\SalonMembership;
use App\Core\Tenancy\Tenancy;
use Illuminate\Database\Eloquent\Collection;

/**
 * Answers "may this member do X, and where?" inside the current salon.
 */
final class Access
{
    /**
     * @return list<string>
     */
    public static function roles(User $user): array
    {
        // Memoised per user and salon for the request or job (Phase 15 audit, PERF-03: a page used
        // to re-read the roles from the database for every permission check — 20+ queries).
        // Cleared at the start of every request and job, and whenever roles change (forget()).
        $key = $user->getKey().':'.(string) getPermissionsTeamId();
        if (! array_key_exists($key, self::$roles)) {
            $user->unsetRelation('roles');
            self::$roles[$key] = array_values($user->getRoleNames()->all());
        }

        return self::$roles[$key];
    }

    /** @var array<string, list<string>> */
    private static array $roles = [];

    /** Forget memoised roles (one user, or everyone). */
    public static function forget(?User $user = null): void
    {
        if ($user === null) {
            self::$roles = [];

            return;
        }
        foreach (array_keys(self::$roles) as $k) {
            if (str_starts_with($k, $user->getKey().':')) {
                unset(self::$roles[$k]);
            }
        }
    }

    public static function scope(User $user, string $permission): ?string
    {
        return PermissionCatalog::broadestScope(self::roles($user), $permission);
    }

    /**
     * @return list<string>
     */
    public static function permissions(User $user): array
    {
        $user->unsetRelation('roles')->unsetRelation('permissions');

        return array_values($user->getAllPermissions()->pluck('name')->all());
    }

    /**
     * Branch ids the member may act in for a permission (null = every branch of the salon).
     *
     * @return list<int>|null
     */
    public static function branchIds(User $user, ?SalonMembership $membership, string $permission): ?array
    {
        $scope = self::scope($user, $permission);

        if ($scope === PermissionCatalog::SCOPE_ALL) {
            return null;
        }

        if ($scope === null || $membership === null) {
            return [];
        }

        return array_map('intval', $membership->branches()->pluck('branches.id')->all());
    }

    /**
     * May the member use $permission for records in all of $branchIds?
     * Scope "all" passes; "branch" needs every branch in the member's assignments;
     * "own" never passes here (callers check ownership themselves).
     *
     * @param  iterable<int>  $branchIds
     */
    public static function allowsInBranches(User $user, string $permission, iterable $branchIds): bool
    {
        $scope = self::scope($user, $permission);
        if ($scope === PermissionCatalog::SCOPE_ALL) {
            return true;
        }
        if ($scope !== PermissionCatalog::SCOPE_BRANCH) {
            return false;
        }

        $mine = self::branchIds($user, Tenancy::membership(), $permission) ?? [];
        $wanted = array_map('intval', is_array($branchIds) ? $branchIds : iterator_to_array($branchIds));

        return $wanted !== [] && array_diff($wanted, $mine) === [];
    }

    /**
     * May the member use $permission for at least one of $branchIds (or anywhere, for scope "all")?
     *
     * @param  iterable<int>  $branchIds
     */
    public static function allowsInAnyBranch(User $user, string $permission, iterable $branchIds): bool
    {
        $scope = self::scope($user, $permission);
        if ($scope === PermissionCatalog::SCOPE_ALL) {
            return true;
        }
        if ($scope !== PermissionCatalog::SCOPE_BRANCH) {
            return false;
        }
        $mine = self::branchIds($user, Tenancy::membership(), $permission) ?? [];
        $wanted = array_map('intval', is_array($branchIds) ? $branchIds : iterator_to_array($branchIds));

        return array_intersect($wanted, $mine) !== [];
    }

    /**
     * Branches visible in the header branch selector.
     *
     * @return Collection<int, Branch>
     */
    public static function visibleBranches(User $user): Collection
    {
        $ids = self::branchIds($user, Tenancy::membership(), 'branch.view');
        $query = Branch::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id');

        return $ids === null ? $query->get() : $query->whereIn('id', $ids)->get();
    }
}
