<?php

namespace App\Modules\Commission\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use App\Modules\Staff\Models\Barber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * How much a barber earns on what they sell (ADR-018). `calc` percent = basis points of the line
 * before tax; fixed = minor units per unit sold. Optional `tiers` replace the value once the
 * barber's month-to-date sales of this kind reach `from_amount`.
 *
 * @property int $id
 * @property string $public_id
 * @property int|null $barber_id
 * @property string $applies_to
 * @property string|null $target_type
 * @property int|null $target_id
 * @property string $calc
 * @property int $value
 * @property list<array{from_amount: int, value: int}>|null $tiers
 * @property Carbon $effective_from
 * @property Carbon|null $effective_to
 * @property bool $is_active
 * @property int $created_by
 */
class CommissionRule extends Model
{
    use BelongsToSalon, HasPublicId;

    public const SERVICE = 'service';

    public const PRODUCT = 'product';

    public const PERCENT = 'percent';

    public const FIXED = 'fixed';

    /** target_type values allowed per applies_to. */
    public const TARGETS = ['service' => ['service', 'service_category'], 'product' => ['product', 'product_category']];

    protected $fillable = ['barber_id', 'applies_to', 'target_type', 'target_id', 'calc', 'value', 'tiers', 'effective_from', 'effective_to', 'is_active', 'created_by'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['tiers' => 'array', 'effective_from' => 'date', 'effective_to' => 'date', 'is_active' => 'boolean', 'value' => 'integer'];
    }

    /** @return BelongsTo<Barber, $this> */
    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class)->withTrashed();
    }

    /**
     * Precedence level (ADR-018): 1 is the most specific.
     * 1 barber + item · 2 barber + category · 3 barber · 4 item · 5 category · 6 everyone.
     */
    public function level(): int
    {
        $target = match (true) {
            $this->target_type === null => 3,
            str_ends_with($this->target_type, '_category') => 2,
            default => 1,
        };

        return $this->barber_id !== null ? $target : $target + 3;
    }
}
