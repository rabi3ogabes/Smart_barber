<?php

namespace App\Modules\Inventory\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $stocktake_id
 * @property int $product_id
 * @property int $expected_qty
 * @property int|null $counted_qty
 * @property int|null $variance
 * @property int $unit_cost
 */
class StocktakeLine extends Model
{
    use BelongsToSalon;

    protected $fillable = ['stocktake_id', 'product_id', 'expected_qty', 'counted_qty', 'unit_cost'];

    protected function casts(): array
    {
        return ['expected_qty' => 'integer', 'counted_qty' => 'integer', 'variance' => 'integer', 'unit_cost' => 'integer'];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
