<?php

namespace App\Modules\Pos\Models;

use App\Core\Tenancy\BelongsToSalon;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Staff\Models\Barber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;
use Spatie\Translatable\HasTranslations;

/**
 * One POS line: a snapshot of name, unit price and tax rate taken when added. On a completed sale
 * only `refunded_quantity` may grow.
 *
 * @property int $id
 * @property int $pos_order_id
 * @property ItemType $type
 * @property string|null $item_type
 * @property int|null $item_id
 * @property int $quantity
 * @property int $unit_price
 * @property int $discount_amount
 * @property int $tax_rate_bp
 * @property int $tax_amount
 * @property int $line_total
 * @property int|null $barber_id
 * @property int $refunded_quantity
 * @property int $sort_order
 */
class PosOrderItem extends Model
{
    use BelongsToSalon, HasTranslations;

    /** @var list<string> */
    public array $translatable = ['name'];

    protected $fillable = ['pos_order_id', 'type', 'item_type', 'item_id', 'name', 'quantity', 'unit_price', 'tax_rate_bp', 'barber_id', 'sort_order'];

    protected $attributes = ['discount_amount' => 0, 'tax_amount' => 0, 'line_total' => 0, 'refunded_quantity' => 0, 'quantity' => 1];

    protected function casts(): array
    {
        return [
            'type' => ItemType::class, 'quantity' => 'integer', 'unit_price' => 'integer', 'discount_amount' => 'integer',
            'tax_rate_bp' => 'integer', 'tax_amount' => 'integer', 'line_total' => 'integer', 'refunded_quantity' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        $guard = function (PosOrderItem $item, bool $deleting): void {
            $status = PosOrder::query()->whereKey($item->pos_order_id)->toBase()->value('status');
            if ($status !== null && $status !== 'draft' && ($deleting || array_diff(array_keys($item->getDirty()), ['refunded_quantity', 'updated_at']) !== [])) {
                throw new LogicException('Lines of a completed sale are frozen.');
            }
        };
        static::updating(fn (PosOrderItem $i) => $guard($i, false));
        static::deleting(fn (PosOrderItem $i) => $guard($i, true));
    }

    public function gross(): int
    {
        return $this->unit_price * $this->quantity;
    }

    /** @return BelongsTo<PosOrder, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(PosOrder::class, 'pos_order_id');
    }

    /** @return BelongsTo<Barber, $this> */
    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class)->withTrashed();
    }
}
