<?php

namespace App\Modules\Pos\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Paid in / paid out of the drawer during a shift. Append-only.
 *
 * @property int $id
 * @property int $cash_shift_id
 * @property string $type
 * @property int $amount
 * @property string $currency
 * @property string $reason
 * @property int $actor_id
 * @property Carbon $created_at
 */
class CashMovement extends Model
{
    use BelongsToSalon;

    public const UPDATED_AT = null;

    protected $fillable = ['cash_shift_id', 'type', 'amount', 'currency', 'reason', 'actor_id'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('cash_movements is append-only.'));
        static::deleting(fn () => throw new LogicException('cash_movements is append-only.'));
    }
}
