<?php

namespace App\Core\Providers;

use App\Core\Contracts\PlanLimits;

/** Default before Billing binds the real limits: nothing is limited. */
final class UnlimitedPlanLimits implements PlanLimits
{
    public function assertCanAdd(int $salonId, string $limit, int $quantity = 1): void {}

    public function allows(int $salonId, string $limit, int $quantity = 1): bool
    {
        return true;
    }
}
