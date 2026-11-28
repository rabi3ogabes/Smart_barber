<?php

namespace App\Modules\Pos\Support;

use App\Modules\Pos\Models\Invoice;
use App\Modules\Pos\Models\InvoiceSequence;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Gapless numbers per salon, kind and year (erd §8). MUST be called inside the transaction that
 * inserts the invoice: the sequence row is locked FOR UPDATE until commit, so concurrent checkouts
 * queue on it, and a rolled-back checkout gives its number back.
 */
final class InvoiceNumbers
{
    /**
     * @param  'invoice'|'credit_note'  $kind
     * @return array{sequence: int, number: string}
     */
    public static function next(int $salonId, string $kind, int $year): array
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Invoice numbers are issued inside the checkout transaction.');
        }
        $find = fn () => InvoiceSequence::query()->where('salon_id', $salonId)->where('kind', $kind)->where('year', $year)->lockForUpdate()->first();
        // Lock the existing row straight away (an insert-first would take a shared lock on it and
        // deadlock concurrent checkouts). Only the year's first document creates it.
        $row = $find();
        if ($row === null) {
            DB::table('invoice_sequences')->insertOrIgnore([
                'salon_id' => $salonId, 'kind' => $kind, 'year' => $year, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $row = $find() ?? throw new LogicException('Invoice sequence could not be created.');
        }
        $next = $row->last_number + 1;
        $row->forceFill(['last_number' => $next])->save();

        $prefix = $kind === Invoice::CREDIT_NOTE ? 'CN' : 'INV';

        return ['sequence' => $next, 'number' => sprintf('%s-%d-%06d', $prefix, $year, $next)];
    }
}
