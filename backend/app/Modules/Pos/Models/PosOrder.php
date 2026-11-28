<?php

namespace App\Modules\Pos\Models;

use App\Core\Identity\Models\User;
use App\Core\Money\Money;
use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use App\Core\Tenancy\Models\Branch;
use App\Modules\Booking\Models\Booking;
use App\Modules\Customer\Models\Customer;
use App\Modules\Pos\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * A POS sale (erd §8). Drafts are edited freely; once completed the lines and totals are frozen —
 * only the payment/refund caches and the refund status may change, and refunds are new rows.
 *
 * @property int $id
 * @property string $public_id
 * @property int $salon_id
 * @property int $branch_id
 * @property int|null $customer_id
 * @property int|null $booking_id
 * @property OrderStatus $status
 * @property int $subtotal_amount
 * @property int $discount_amount
 * @property int $tax_amount
 * @property int $tip_amount
 * @property int $total_amount
 * @property int $paid_amount
 * @property int $refunded_amount
 * @property string $currency
 * @property int|null $cash_shift_id
 * @property int $opened_by
 * @property int|null $completed_by
 * @property Carbon|null $completed_at
 * @property string|null $notes
 * @property Carbon $created_at
 */
class PosOrder extends Model
{
    use BelongsToSalon, HasPublicId;

    /** What may still change on a closed sale. */
    private const CLOSED_COLUMNS = ['status', 'paid_amount', 'refunded_amount', 'updated_at'];

    protected $fillable = ['branch_id', 'customer_id', 'booking_id', 'status', 'currency', 'opened_by', 'notes'];

    protected $attributes = ['status' => 'draft', 'subtotal_amount' => 0, 'discount_amount' => 0, 'tax_amount' => 0, 'tip_amount' => 0, 'total_amount' => 0, 'paid_amount' => 0, 'refunded_amount' => 0];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'completed_at' => 'datetime',
            'subtotal_amount' => 'integer', 'discount_amount' => 'integer', 'tax_amount' => 'integer', 'tip_amount' => 'integer',
            'total_amount' => 'integer', 'paid_amount' => 'integer', 'refunded_amount' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (PosOrder $o): void {
            $original = OrderStatus::from((string) $o->getRawOriginal('status'));
            if ($original === OrderStatus::Void || ($original->isClosedSale() && array_diff(array_keys($o->getDirty()), self::CLOSED_COLUMNS) !== [])) {
                throw new LogicException('A completed sale is frozen; refund it instead.');
            }
        });
        static::deleting(fn () => throw new LogicException('POS orders are never deleted; void a draft instead.'));
    }

    public function money(int $minor): Money
    {
        return Money::ofMinor($minor, $this->currency);
    }

    /** Amount still to pay: total minus succeeded payments (positive minor units). */
    public function dueAmount(): int
    {
        return max(0, $this->total_amount - $this->paid_amount);
    }

    /** @return HasMany<PosOrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PosOrderItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<PosOrderDiscount, $this> */
    public function discounts(): HasMany
    {
        return $this->hasMany(PosOrderDiscount::class)->orderBy('id');
    }

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->orderBy('id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<User, $this> */
    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}
