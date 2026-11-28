<?php

namespace App\Modules\Membership\Models;

use App\Core\Money\Money;
use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

/**
 * A membership the salon sells (erd §10): a price per period, the services it includes (a quantity
 * per term, or unlimited with a fair-use cap), a discount on everything else, and its abuse limits.
 *
 * @property int $id
 * @property string $public_id
 * @property int $salon_id
 * @property int $price
 * @property string $period
 * @property int $extras_discount_bp
 * @property int $max_uses_per_day
 * @property int $max_pauses_per_term
 * @property int $max_pause_days
 * @property list<int>|null $branch_ids
 * @property bool $is_active
 */
class MembershipPlan extends Model
{
    use BelongsToSalon, HasPublicId, HasTranslations, SoftDeletes;

    public const PERIODS = ['monthly' => 1, 'quarterly' => 3, 'yearly' => 12];

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    protected $fillable = ['name', 'description', 'price', 'period', 'extras_discount_bp', 'max_uses_per_day', 'max_pauses_per_term', 'max_pause_days', 'branch_ids', 'is_active'];

    protected function casts(): array
    {
        return [
            'price' => 'integer', 'extras_discount_bp' => 'integer', 'max_uses_per_day' => 'integer', 'max_pauses_per_term' => 'integer',
            'max_pause_days' => 'integer', 'branch_ids' => 'array', 'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<MembershipPlanService, $this> */
    public function services(): HasMany
    {
        return $this->hasMany(MembershipPlanService::class, 'plan_id')->orderBy('id');
    }

    public function appliesAt(int $branchId): bool
    {
        return $this->branch_ids === null || $this->branch_ids === [] || in_array($branchId, $this->branch_ids, true);
    }

    public function priceIn(string $currency): Money
    {
        return Money::ofMinor($this->price, $currency);
    }
}
