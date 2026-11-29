<?php

namespace App\Modules\Billing\Support;

use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Gapless platform invoice numbers per year, SB-YYYY-NNNNNN (ADR-019). The year's counter lives in
 * platform_settings and is locked FOR UPDATE until the issuing transaction commits, so concurrent
 * issues queue on it and a rollback gives the number back.
 */
final class InvoiceNumbers
{
    public static function next(int $year): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Platform invoice numbers are issued inside a transaction.');
        }
        $key = "billing.sequence.{$year}";
        $find = fn () => DB::table('platform_settings')->where('key', $key)->lockForUpdate()->first();
        $row = $find();
        if ($row === null) {
            DB::table('platform_settings')->insertOrIgnore(['key' => $key, 'value' => '0', 'created_at' => now(), 'updated_at' => now()]);
            $row = $find() ?? throw new LogicException('Invoice sequence could not be created.');
        }
        $next = (int) json_decode((string) $row->value) + 1;
        DB::table('platform_settings')->where('key', $key)->update(['value' => (string) $next, 'updated_at' => now()]);

        return sprintf('SB-%d-%06d', $year, $next);
    }
}
