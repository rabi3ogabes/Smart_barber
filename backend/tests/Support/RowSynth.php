<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Inserts a minimal row into any tenant table for isolation crawls (Phase 15): every NOT NULL column
 * without a default gets a value of its type; foreign keys point at the salon's own rows (created
 * recursively when missing). Rows are odd but valid — enough to prove another salon can't reach them.
 */
final class RowSynth
{
    public static function ensure(string $table, int $salonId, int $depth = 0): ?int
    {
        $existing = DB::table($table)->when(self::hasColumn($table, 'salon_id'), fn ($q) => $q->where('salon_id', $salonId))->orderByDesc('id')->value('id');
        if ($existing !== null) {
            return (int) $existing;
        }
        if ($depth > 4) {
            return null;
        }
        $db = DB::getDatabaseName();
        $columns = DB::select('SELECT COLUMN_NAME c, DATA_TYPE t, IS_NULLABLE n, COLUMN_DEFAULT d, EXTRA e, CHARACTER_MAXIMUM_LENGTH l FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?', [$db, $table]);
        $fks = collect(DB::select('SELECT COLUMN_NAME c, REFERENCED_TABLE_NAME r FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL', [$db, $table]))->keyBy('c');
        $row = [];
        foreach ($columns as $col) {
            if (str_contains((string) $col->e, 'auto_increment')) {
                continue;
            }
            $name = $col->c;
            if ($name === 'salon_id') {
                $row[$name] = $salonId;

                continue;
            }
            if ($name === 'public_id') {
                $row[$name] = (string) Str::ulid();

                continue;
            }
            if ($fks->has($name)) {
                $ref = $fks[$name]->r;
                if ($col->n === 'YES' && $ref !== 'salons') {
                    continue;
                }
                $id = $ref === 'salons' ? $salonId : self::ensure($ref, $salonId, $depth + 1);
                if ($id === null) {
                    return null;
                }
                $row[$name] = $id;

                continue;
            }
            if ($col->n === 'YES' || $col->d !== null) {
                continue;
            }
            $row[$name] = match (true) {
                in_array($col->t, ['int', 'bigint', 'smallint', 'tinyint', 'mediumint', 'decimal'], true) => 1,
                in_array($col->t, ['json'], true) => '{}',
                in_array($col->t, ['timestamp', 'datetime'], true) => now(),
                $col->t === 'date' => now()->toDateString(),
                $col->t === 'time' => '10:00:00',
                default => Str::limit('x'.Str::random(8), max(1, (int) ($col->l ?? 9) - 1), ''),
            };
        }

        return (int) DB::table($table)->insertGetId($row);
    }

    private static function hasColumn(string $table, string $column): bool
    {
        return DB::getSchemaBuilder()->hasColumn($table, $column);
    }
}
