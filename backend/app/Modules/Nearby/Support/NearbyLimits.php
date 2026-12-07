<?php

namespace App\Modules\Nearby\Support;

use App\Modules\Billing\Support\PlatformSettings;

/**
 * The platform ceilings (Super Admin) that every salon setting is clamped to — at save time and
 * again at decision time, so lowering a ceiling takes effect immediately.
 */
final class NearbyLimits
{
    public const MIN_RADIUS_M = 200;

    /** @return array{max_radius_m: int, max_per_day: int, max_per_week: int, min_gap_hours: int} */
    public static function platform(): array
    {
        return [
            'max_radius_m' => max(self::MIN_RADIUS_M, (int) PlatformSettings::get('nearby.max_radius_m')),
            'max_per_day' => max(1, (int) PlatformSettings::get('nearby.max_per_day')),
            'max_per_week' => max(1, (int) PlatformSettings::get('nearby.max_per_week')),
            'min_gap_hours' => max(1, (int) PlatformSettings::get('nearby.min_gap_hours')),
        ];
    }

    /** Great-circle distance in metres (haversine). */
    public static function distanceM(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1.0, sqrt($a)));
    }
}
