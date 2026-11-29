<?php

namespace App\Modules\Inventory\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Stock of one product at one branch. `on_hand` is a cache of the movement ledger's sum, written
 * only by StockLedger in the same transaction as the movement (ADR-018).
 *
 * @property int $id
 * @property int $branch_id
 * @property int $product_id
 * @property int $on_hand
 * @property int|null $low_stock_threshold
 * @property Carbon|null $low_alerted_at
 */
class BranchStock extends Model
{
    use BelongsToSalon;

    protected $table = 'branch_stock';

    protected $fillable = ['branch_id', 'product_id', 'low_stock_threshold'];

    protected $attributes = ['on_hand' => 0];

    protected function casts(): array
    {
        return ['on_hand' => 'integer', 'low_stock_threshold' => 'integer', 'low_alerted_at' => 'datetime'];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function isLow(): bool
    {
        return $this->low_stock_threshold !== null && $this->on_hand <= $this->low_stock_threshold;
    }
}
