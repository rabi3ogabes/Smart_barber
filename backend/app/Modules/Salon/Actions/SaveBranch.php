<?php

namespace App\Modules\Salon\Actions;

use App\Core\Contracts\PlanLimits;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Tenancy;

final class SaveBranch
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(?Branch $branch, array $data): Branch
    {
        if ($branch === null || (! $branch->is_active && ($data['is_active'] ?? false))) {
            app(PlanLimits::class)->assertCanAdd((int) Tenancy::id(), PlanLimits::BRANCHES); // ADR-019 hard stop
        }
        $branch ??= new Branch;
        $branch->fill($data)->save();

        return $branch;
    }
}
