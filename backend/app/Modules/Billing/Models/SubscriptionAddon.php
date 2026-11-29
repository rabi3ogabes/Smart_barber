<?php

namespace App\Modules\Billing\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $subscription_id
 * @property int $addon_id
 * @property int $price_amount
 * @property Carbon $started_at
 * @property Carbon|null $ended_at
 */
class SubscriptionAddon extends Model
{
    protected $fillable = ['subscription_id', 'addon_id', 'price_amount', 'started_at', 'ended_at'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'ended_at' => 'datetime', 'price_amount' => 'integer'];
    }

    /** @return BelongsTo<Addon, $this> */
    public function addon(): BelongsTo
    {
        return $this->belongsTo(Addon::class);
    }
}
