<?php

namespace App\Modules\Smart\Support;

use App\Core\Settings\Settings;
use App\Core\Tenancy\Models\Salon;

/**
 * Rebooking reminder settings per salon (ADR-015). Quiet hours are salon-local "HH:MM" and may
 * wrap past midnight (21:00 → 10:00).
 */
final class RebookingSettings
{
    public const DEFAULTS = [
        'offset_days' => 3,      // remind this many days before the predicted date
        'cap_days' => 30,        // at most one reminder in this many days
        'late_days' => 14,       // stop reminding this long after the predicted date passed
        'quiet_start' => '21:00',
        'quiet_end' => '10:00',
        'snooze_days' => 7,
    ];

    /** @return array{offset_days: int, cap_days: int, late_days: int, quiet_start: string, quiet_end: string, snooze_days: int} */
    public static function for(Salon $salon): array
    {
        $stored = (array) Settings::get($salon, 'smart.rebooking', []);
        $s = array_merge(self::DEFAULTS, array_intersect_key($stored, self::DEFAULTS));

        return [
            'offset_days' => max(0, (int) $s['offset_days']),
            'cap_days' => max(1, (int) $s['cap_days']),
            'late_days' => max(0, (int) $s['late_days']),
            'quiet_start' => (string) $s['quiet_start'],
            'quiet_end' => (string) $s['quiet_end'],
            'snooze_days' => max(1, (int) $s['snooze_days']),
        ];
    }

    /** True when salon-local [time] (HH:MM) falls in the quiet window. */
    public static function isQuiet(string $time, string $start, string $end): bool
    {
        if ($start === $end) {
            return false;
        }

        return $start < $end ? ($time >= $start && $time < $end) : ($time >= $start || $time < $end);
    }
}
