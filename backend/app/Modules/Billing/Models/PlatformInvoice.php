<?php

namespace App\Modules\Billing\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\Models\Salon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * An invoice from the platform to a salon (rule 3). Once issued, its lines and amounts never
 * change: it is paid, or voided (and replaced). Only status, payment and reminder fields move.
 *
 * @property int $id
 * @property string $public_id
 * @property string $number
 * @property int $salon_id
 * @property int|null $subscription_id
 * @property string $reason
 * @property string $status
 * @property list<array{description: array<string, string>, amount: int}> $lines
 * @property int $subtotal_amount
 * @property int $discount_amount
 * @property int $credit_applied_amount
 * @property int $tax_rate_bp
 * @property int $tax_amount
 * @property int $total_amount
 * @property string $currency
 * @property Carbon|null $period_start
 * @property Carbon|null $period_end
 * @property Carbon $issued_at
 * @property Carbon $due_at
 * @property Carbon|null $paid_at
 * @property Carbon|null $voided_at
 * @property string|null $void_reason
 * @property int $reminders_sent
 * @property Carbon|null $last_reminded_at
 */
class PlatformInvoice extends Model
{
    use HasPublicId;

    public const OPEN = 'open';

    public const PAID = 'paid';

    public const VOID = 'void';

    /** Fields that may change after issue. */
    private const MUTABLE = ['status', 'paid_at', 'voided_at', 'void_reason', 'reminders_sent', 'last_reminded_at', 'updated_at'];

    /** Written by Billing only, never from request input; created with forceCreate. */
    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::updating(function (self $i) {
            if (array_diff(array_keys($i->getDirty()), self::MUTABLE) !== []) {
                throw new LogicException('Issued invoices are immutable; void and reissue instead.');
            }
            if (in_array($i->getOriginal('status'), [self::PAID, self::VOID], true) && $i->isDirty('status')) {
                throw new LogicException('A paid or void invoice is final.');
            }
        });
        static::deleting(fn () => throw new LogicException('Invoices are never deleted.'));
    }

    protected function casts(): array
    {
        return [
            'lines' => 'array', 'period_start' => 'datetime', 'period_end' => 'datetime', 'issued_at' => 'datetime', 'due_at' => 'datetime',
            'paid_at' => 'datetime', 'voided_at' => 'datetime', 'last_reminded_at' => 'datetime',
            'subtotal_amount' => 'integer', 'discount_amount' => 'integer', 'credit_applied_amount' => 'integer', 'tax_amount' => 'integer', 'total_amount' => 'integer',
        ];
    }

    /** @return BelongsTo<Salon, $this> */
    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }

    /** @return HasMany<PlatformPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(PlatformPayment::class, 'invoice_id');
    }
}
