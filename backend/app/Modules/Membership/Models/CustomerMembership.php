<?php

namespace App\Modules\Membership\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use App\Modules\Customer\Models\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A customer's membership on a plan: active → paused ↔ active → cancelled | expired. The current
 * term runs period_starts_on … ends_on (dates in the salon's local calendar); usage limits count
 * within it. The database allows one active-or-paused membership per customer and plan.
 *
 * @property int $id
 * @property string $public_id
 * @property int $salon_id
 * @property int $customer_id
 * @property int $plan_id
 * @property int|null $home_branch_id
 * @property string $status
 * @property Carbon $starts_on
 * @property Carbon $period_starts_on
 * @property Carbon $ends_on
 * @property Carbon $renew_at
 * @property bool $auto_renew
 * @property string|null $gateway_subscription_ref
 * @property Carbon|null $paused_from
 * @property Carbon|null $paused_until
 * @property int $pauses_used
 * @property Carbon|null $cancelled_at
 * @property int $price_snapshot
 * @property string $currency
 * @property Carbon $created_at
 */
class CustomerMembership extends Model
{
    use BelongsToSalon, HasPublicId;

    public const ACTIVE = 'active';

    public const PAUSED = 'paused';

    public const CANCELLED = 'cancelled';

    public const EXPIRED = 'expired';

    protected $fillable = ['customer_id', 'plan_id', 'home_branch_id', 'status', 'starts_on', 'period_starts_on', 'ends_on', 'renew_at', 'auto_renew', 'price_snapshot', 'currency'];

    protected $attributes = ['pauses_used' => 0, 'auto_renew' => true];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date', 'period_starts_on' => 'date', 'ends_on' => 'date', 'renew_at' => 'date',
            'paused_from' => 'date', 'paused_until' => 'date', 'cancelled_at' => 'datetime',
            'auto_renew' => 'boolean', 'pauses_used' => 'integer', 'price_snapshot' => 'integer',
        ];
    }

    /** @return BelongsTo<MembershipPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'plan_id')->withTrashed();
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /** @return HasMany<MembershipUsage, $this> */
    public function usages(): HasMany
    {
        return $this->hasMany(MembershipUsage::class)->orderByDesc('used_at')->orderByDesc('id');
    }

    /** @return HasMany<MembershipCharge, $this> */
    public function charges(): HasMany
    {
        return $this->hasMany(MembershipCharge::class)->orderByDesc('period_start');
    }

    public function isLive(): bool
    {
        return in_array($this->status, [self::ACTIVE, self::PAUSED], true);
    }
}
