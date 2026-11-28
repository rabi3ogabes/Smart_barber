<?php

namespace App\Modules\Payment\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use App\Modules\Payment\Enums\PaymentKind;
use App\Modules\Payment\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * The payments ledger (ADR-003, erd §7). Refunds are new negative rows linked by
 * `refund_of_payment_id`. The only allowed change is pending → succeeded / failed / cancelled
 * (with the provider reference and the time); everything else is append-only.
 *
 * @property int $id
 * @property string $public_id
 * @property int $salon_id
 * @property int|null $branch_id
 * @property string $payable_type
 * @property int $payable_id
 * @property int|null $customer_id
 * @property int $payment_method_id
 * @property PaymentKind $kind
 * @property int|null $refund_of_payment_id
 * @property int $amount
 * @property string $currency
 * @property PaymentStatus $status
 * @property string|null $provider
 * @property string|null $provider_ref
 * @property int|null $tendered_amount
 * @property int|null $change_amount
 * @property int|null $cash_shift_id
 * @property int|null $received_by
 * @property array<string, mixed>|null $meta
 * @property Carbon|null $succeeded_at
 * @property Carbon $created_at
 */
class Payment extends Model
{
    use BelongsToSalon, HasPublicId;

    /** Columns that may change while a payment is pending. */
    private const SETTLEMENT_COLUMNS = ['status', 'succeeded_at', 'provider_ref', 'meta', 'updated_at'];

    protected $fillable = [
        'branch_id', 'payable_type', 'payable_id', 'customer_id', 'payment_method_id', 'kind', 'refund_of_payment_id',
        'amount', 'currency', 'status', 'provider', 'provider_ref', 'tendered_amount', 'change_amount', 'cash_shift_id',
        'received_by', 'meta', 'succeeded_at',
    ];

    protected function casts(): array
    {
        return [
            'kind' => PaymentKind::class,
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'tendered_amount' => 'integer',
            'change_amount' => 'integer',
            'meta' => 'array',
            'succeeded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Payment $p): void {
            $original = PaymentStatus::from((string) $p->getRawOriginal('status'));
            $changed = array_keys($p->getDirty());
            if ($original !== PaymentStatus::Pending || array_diff($changed, self::SETTLEMENT_COLUMNS) !== []) {
                throw new LogicException('payments are append-only once settled; record a refund instead.');
            }
        });
        static::deleting(fn () => throw new LogicException('payments are append-only.'));
    }

    /** @return MorphTo<Model, $this> */
    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<PaymentMethod, $this> */
    public function method(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    /** @return BelongsTo<Payment, $this> */
    public function refundOf(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'refund_of_payment_id');
    }

    /** @return HasMany<Payment, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Payment::class, 'refund_of_payment_id');
    }

    /** What is left to refund on this payment (positive minor units): amount + its non-failed refunds. */
    public function refundable(): int
    {
        $refunded = (int) $this->refunds()->whereIn('status', [PaymentStatus::Succeeded->value, PaymentStatus::Pending->value])->sum('amount');

        return max(0, $this->amount + $refunded);
    }
}
