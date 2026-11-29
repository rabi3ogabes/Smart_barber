<?php

namespace App\Modules\Inventory\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $purchase_order_id
 * @property int $product_id
 * @property int $qty_ordered
 * @property int $qty_received
 * @property int $unit_cost
 */
class PurchaseOrderItem extends Model
{
    use BelongsToSalon;

    protected $fillable = ['purchase_order_id', 'product_id', 'qty_ordered', 'unit_cost'];

    protected $attributes = ['qty_received' => 0];

    protected function casts(): array
    {
        return ['qty_ordered' => 'integer', 'qty_received' => 'integer', 'unit_cost' => 'integer'];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
