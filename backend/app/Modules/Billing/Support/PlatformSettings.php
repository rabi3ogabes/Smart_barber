<?php

namespace App\Modules\Billing\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Platform-wide settings edited in the Super Admin console (ADR-019), with their defaults.
 */
final class PlatformSettings
{
    public const DEFAULTS = [
        'billing.invoice_due_days' => 7,       // days to pay an invoice
        'billing.grace_days' => 7,             // past due this long → grace
        'billing.suspend_after_grace_days' => 7, // grace this long → suspended
        'billing.reminder_days' => [1, 3, 7],  // dunning emails, days after the due date
        'billing.tax_rate_bp' => 0,            // VAT on platform invoices (Qatar: none today)
        'billing.default_plan' => 'starter',
        'billing.default_period_months' => 1,
        'platform.support_email' => 'support@smartbarber.app',
        // Nearby alerts (Phase 16): ceilings every salon's own settings must stay within.
        'nearby.max_radius_m' => 5000,
        'nearby.max_per_day' => 1,
        'nearby.max_per_week' => 3,
        'nearby.min_gap_hours' => 24,
    ];

    public static function get(string $key): mixed
    {
        $stored = Cache::remember("platform-setting:{$key}", 300, fn () => DB::table('platform_settings')->where('key', $key)->value('value'));

        return $stored === null ? (self::DEFAULTS[$key] ?? null) : json_decode((string) $stored, true);
    }

    public static function set(string $key, mixed $value): void
    {
        DB::table('platform_settings')->updateOrInsert(['key' => $key], ['value' => json_encode($value), 'updated_at' => now(), 'created_at' => now()]);
        Cache::forget("platform-setting:{$key}");
    }

    /** @return array<string, mixed> */
    public static function all(): array
    {
        $out = [];
        foreach (array_keys(self::DEFAULTS) as $k) {
            $out[$k] = self::get($k);
        }

        return $out;
    }
}
