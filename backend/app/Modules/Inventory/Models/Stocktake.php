<?php

namespace App\Modules\Inventory\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use App\Core\Tenancy\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A stock count at one branch: counting → completed (variances posted) or cancelled.
 *
 * @property int $id
 * @property string $public_id
 * @property int $branch_id
 * @property string $status
 * @property int $started_by
 * @property int|null $completed_by
 * @property Carbon|null $completed_at
 * @property string|null $notes
 * @property Carbon $created_at
 */
class Stocktake extends Model
{
    use BelongsToSalon, HasPublicId;

    public const COUNTING = 'counting';

    public const COMPLETED = 'completed';

    public const CANCELLED = 'cancelled';

    protected $fillable = ['branch_id', 'started_by', 'notes'];

    protected $attributes = ['status' => self::COUNTING];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }

    /** @return HasMany<StocktakeLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(StocktakeLine::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class)->withTrashed();
    }
}
