<?php

namespace App\Modules\Billing\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\Models\Salon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A salon's subscription (ADR-019): trialing → active; an unpaid invoice past due → past_due →
 * grace → suspended; payment brings it back to active. Cancelled ends at the period end.
 *
 * @property int $id
 * @property string $public_id
 * @property int $salon_id
 * @property int $plan_id
 * @property int $period_months
 * @property string $status
 * @property int $price_amount
 * @property string $currency
 * @property Carbon|null $trial_ends_at
 * @property Carbon $current_period_start
 * @property Carbon $current_period_end
 * @property bool $cancel_at_period_end
 * @property int|null $coupon_id
 * @property Carbon|null $coupon_ends_at
 * @property Carbon|null $past_due_since
 * @property Carbon|null $grace_ends_at
 * @property Carbon|null $suspended_at
 * @property Carbon|null $cancelled_at
 */
class SalonSubscription extends Model
{
    use HasPublicId;

    public const TRIALING = 'trialing';

    public const ACTIVE = 'active';

    public const PAST_DUE = 'past_due';

    public const GRACE = 'grace';

    public const SUSPENDED = 'suspended';

    public const CANCELLED = 'cancelled';

    /** Statuses that still grant the plan's features. */
    public const LIVE = [self::TRIALING, self::ACTIVE, self::PAST_DUE, self::GRACE];

    protected $fillable = ['salon_id', 'plan_id', 'period_months', 'status', 'price_amount', 'currency', 'trial_ends_at', 'current_period_start', 'current_period_end'];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime', 'current_period_start' => 'datetime', 'current_period_end' => 'datetime', 'coupon_ends_at' => 'datetime',
            'past_due_since' => 'datetime', 'grace_ends_at' => 'datetime', 'suspended_at' => 'datetime', 'cancelled_at' => 'datetime',
            'cancel_at_period_end' => 'boolean', 'price_amount' => 'integer', 'period_months' => 'integer',
        ];
    }

    /** @return BelongsTo<SubscriptionPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    /** @return BelongsTo<Salon, $this> */
    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }

    /** @return BelongsTo<Coupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /** @return HasMany<SubscriptionAddon, $this> */
    public function addons(): HasMany
    {
        return $this->hasMany(SubscriptionAddon::class, 'subscription_id');
    }

    /** @return HasMany<SubscriptionAddon, $this> */
    public function activeAddons(): HasMany
    {
        return $this->addons()->whereNull('ended_at');
    }

    public function isLive(): bool
    {
        return in_array($this->status, self::LIVE, true);
    }
}
