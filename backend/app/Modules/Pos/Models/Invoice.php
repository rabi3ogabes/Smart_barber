<?php

namespace App\Modules\Pos\Models;

use App\Core\Money\Money;
use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * A tax invoice or credit note: gapless number per salon, kind and year, with seller, customer and
 * line snapshots, so later edits (or a customer's anonymisation) never change an issued document.
 * Credit notes carry negative amounts. Append-only.
 *
 * @property int $id
 * @property string $public_id
 * @property int $salon_id
 * @property int $branch_id
 * @property int $pos_order_id
 * @property string $kind
 * @property int|null $credit_note_of_id
 * @property int $year
 * @property int $sequence
 * @property string $number
 * @property Carbon $issued_at
 * @property array<string, mixed> $seller_snapshot
 * @property array<string, mixed>|null $customer_snapshot
 * @property list<array<string, mixed>> $lines_snapshot
 * @property int $subtotal_amount
 * @property int $discount_amount
 * @property int $tax_amount
 * @property int $tip_amount
 * @property int $total_amount
 * @property string $currency
 * @property array<string, mixed>|null $e_invoice_payload
 */
class Invoice extends Model
{
    use BelongsToSalon, HasPublicId;

    public const INVOICE = 'invoice';

    public const CREDIT_NOTE = 'credit_note';

    protected $guarded = ['id', 'salon_id'];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime', 'seller_snapshot' => 'array', 'customer_snapshot' => 'array', 'lines_snapshot' => 'array',
            'e_invoice_payload' => 'array', 'subtotal_amount' => 'integer', 'discount_amount' => 'integer', 'tax_amount' => 'integer',
            'tip_amount' => 'integer', 'total_amount' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Invoices are append-only; issue a credit note.'));
        static::deleting(fn () => throw new LogicException('Invoices are append-only.'));
    }

    public function money(int $minor): Money
    {
        return Money::ofMinor($minor, $this->currency);
    }

    /** @return BelongsTo<PosOrder, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(PosOrder::class, 'pos_order_id');
    }

    /** @return BelongsTo<Invoice, $this> */
    public function creditNoteOf(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'credit_note_of_id');
    }
}
