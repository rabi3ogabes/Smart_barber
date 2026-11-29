<?php

namespace App\Modules\Inventory\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One line of the stock ledger (rule 4: append-only). Corrections are new movements.
 *
 * @property int $id
 * @property int $branch_id
 * @property int $product_id
 * @property string $type
 * @property int $quantity
 * @property int $unit_cost
 * @property string|null $source_type
 * @property int|null $source_id
 * @property string|null $transfer_group
 * @property string|null $reason
 * @property string|null $actor_type
 * @property int|null $actor_id
 * @property Carbon $created_at
 */
class InventoryMovement extends Model
{
    use BelongsToSalon;

    public const PURCHASE = 'purchase';

    public const SALE = 'sale';

    public const SERVICE_USE = 'service_use';

    public const ADJUSTMENT = 'adjustment';

    public const TRANSFER_OUT = 'transfer_out';

    public const TRANSFER_IN = 'transfer_in';

    public const RETURN = 'return';

    public const STOCKTAKE = 'stocktake';

    public const TYPES = [self::PURCHASE, self::SALE, self::SERVICE_USE, self::ADJUSTMENT, self::TRANSFER_OUT, self::TRANSFER_IN, self::RETURN, self::STOCKTAKE];

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Inventory movements are append-only.'));
        static::deleting(fn () => throw new LogicException('Inventory movements are append-only.'));
    }

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'unit_cost' => 'integer', 'created_at' => 'datetime'];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
