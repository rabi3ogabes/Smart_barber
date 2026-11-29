<?php

namespace App\Modules\Billing\Models;

use App\Core\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * A plan the platform sells (ADR-019). `prices` holds the total for each billing period in months
 * (1, 3, 6, 12); `limits` the plan's allowances (null = unlimited).
 *
 * @property int $id
 * @property string $public_id
 * @property string $code
 * @property string $currency
 * @property array<int, int> $prices months => total price (JSON keys "1", "3"… read back as ints)
 * @property array<string, int|null> $limits
 * @property int $trial_days
 * @property bool $is_public
 * @property bool $is_active
 * @property int $sort_order
 */
class SubscriptionPlan extends Model
{
    use HasPublicId, HasTranslations;

    public const PERIODS = [1, 3, 6, 12];

    public const LIMITS = ['branches', 'staff_seats', 'bookings_per_month', 'ai_generations_per_month', 'whatsapp_messages_per_month', 'storage_gb'];

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    protected $fillable = ['code', 'name', 'description', 'currency', 'prices', 'limits', 'trial_days', 'is_public', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['prices' => 'array', 'limits' => 'array', 'is_public' => 'boolean', 'is_active' => 'boolean', 'trial_days' => 'integer'];
    }

    /** @return HasMany<PlanFeature, $this> */
    public function features(): HasMany
    {
        return $this->hasMany(PlanFeature::class, 'plan_id');
    }

    public function priceFor(int $months): ?int
    {
        return array_key_exists($months, $this->prices) ? (int) $this->prices[$months] : null;
    }
}
