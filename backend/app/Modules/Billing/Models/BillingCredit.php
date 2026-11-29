<?php

namespace App\Modules\Billing\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * A salon's account credit ledger (rule 4: append-only). The balance is the sum.
 *
 * @property int $id
 * @property int $salon_id
 * @property int $amount
 * @property string $currency
 * @property string $reason
 * @property int|null $invoice_id
 * @property string|null $note
 */
class BillingCredit extends Model
{
    public const UPDATED_AT = null;

    /** Written by Billing only, never from request input; created with forceCreate. */
    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Credits are append-only.'));
        static::deleting(fn () => throw new LogicException('Credits are append-only.'));
    }

    public static function balance(int $salonId): int
    {
        return (int) self::query()->where('salon_id', $salonId)->sum('amount');
    }
}
