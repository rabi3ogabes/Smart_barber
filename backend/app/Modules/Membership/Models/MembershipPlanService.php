<?php

namespace App\Modules\Membership\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;

/**
 * A service a plan includes: `quantity` uses per term, or unlimited (null) up to `fair_use_cap`.
 *
 * @property int $id
 * @property int $plan_id
 * @property int $service_id
 * @property int|null $quantity
 * @property int|null $fair_use_cap
 */
class MembershipPlanService extends Model
{
    use BelongsToSalon;

    protected $fillable = ['plan_id', 'service_id', 'quantity', 'fair_use_cap'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'fair_use_cap' => 'integer'];
    }

    /** Uses allowed per term. */
    public function allowance(): int
    {
        return $this->quantity ?? (int) $this->fair_use_cap;
    }
}
