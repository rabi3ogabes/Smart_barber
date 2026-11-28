<?php

namespace App\Modules\Pos\Models;

use App\Core\Identity\Models\User;
use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use App\Core\Tenancy\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * A cash drawer session per branch: opened with a counted float, closed with counted cash; the
 * expected amount is derived from the shift's cash payments, refunds and paid in/out. One open
 * shift per branch (unique generated column). Closed shifts are frozen.
 *
 * @property int $id
 * @property string $public_id
 * @property int $branch_id
 * @property string $status
 * @property int $opened_by
 * @property Carbon $opened_at
 * @property int $opening_float
 * @property int|null $closed_by
 * @property Carbon|null $closed_at
 * @property int|null $expected_cash
 * @property int|null $counted_cash
 * @property int|null $variance
 * @property string $currency
 * @property string|null $notes
 */
class CashShift extends Model
{
    use BelongsToSalon, HasPublicId;

    protected $fillable = ['branch_id', 'status', 'opened_by', 'opened_at', 'opening_float', 'currency', 'notes'];

    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'closed_at' => 'datetime', 'opening_float' => 'integer', 'expected_cash' => 'integer', 'counted_cash' => 'integer', 'variance' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updating(function (CashShift $s): void {
            if ($s->getRawOriginal('status') === 'closed') {
                throw new LogicException('A closed cash shift is frozen.');
            }
        });
        static::deleting(fn () => throw new LogicException('Cash shifts are never deleted.'));
    }

    /** @return HasMany<CashMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(CashMovement::class)->orderBy('id');
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<User, $this> */
    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    /** @return BelongsTo<User, $this> */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
