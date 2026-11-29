<?php

namespace App\Modules\Billing\Models;

use App\Core\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property string $code
 * @property string $calc
 * @property int $value
 * @property string|null $currency
 * @property string $duration
 * @property int|null $duration_months
 * @property int|null $max_redemptions
 * @property list<string>|null $plan_codes
 * @property Carbon|null $expires_at
 * @property bool $is_active
 */
class Coupon extends Model
{
    use HasPublicId;

    protected $fillable = ['code', 'calc', 'value', 'currency', 'duration', 'duration_months', 'max_redemptions', 'plan_codes', 'expires_at', 'is_active'];

    protected function casts(): array
    {
        return ['plan_codes' => 'array', 'expires_at' => 'datetime', 'is_active' => 'boolean', 'value' => 'integer'];
    }

    /** The discount on an amount, never more than the amount. */
    public function discountOn(int $amount): int
    {
        return min($amount, $this->calc === 'percent' ? intdiv($amount * $this->value + 5000, 10000) : $this->value);
    }
}
