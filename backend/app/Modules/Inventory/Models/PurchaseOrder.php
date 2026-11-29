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
 * draft → ordered → partially_received → received; draft or ordered → cancelled.
 *
 * @property int $id
 * @property string $public_id
 * @property int $branch_id
 * @property int $supplier_id
 * @property string $reference
 * @property string $status
 * @property Carbon|null $expected_on
 * @property int $total_amount
 * @property string $currency
 * @property string|null $notes
 * @property int $created_by
 * @property Carbon|null $ordered_at
 * @property Carbon|null $received_at
 * @property Carbon|null $cancelled_at
 * @property Carbon $created_at
 */
class PurchaseOrder extends Model
{
    use BelongsToSalon, HasPublicId;

    public const DRAFT = 'draft';

    public const ORDERED = 'ordered';

    public const PARTIAL = 'partially_received';

    public const RECEIVED = 'received';

    public const CANCELLED = 'cancelled';

    protected $fillable = ['branch_id', 'supplier_id', 'reference', 'expected_on', 'currency', 'notes', 'created_by'];

    protected $attributes = ['status' => self::DRAFT, 'total_amount' => 0];

    protected function casts(): array
    {
        return ['expected_on' => 'date', 'ordered_at' => 'datetime', 'received_at' => 'datetime', 'cancelled_at' => 'datetime', 'total_amount' => 'integer'];
    }

    /** @return HasMany<PurchaseOrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class)->withTrashed();
    }
}
