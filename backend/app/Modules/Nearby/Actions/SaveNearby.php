<?php

namespace App\Modules\Nearby\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Tenancy\Models\Branch;
use App\Modules\Nearby\Models\NearbySettings;
use App\Modules\Nearby\Models\NearbyZone;
use App\Modules\Nearby\Support\NearbyLimits;
use Illuminate\Support\Facades\DB;

/** Saves the salon's limits and its branch zones, refusing anything above the platform ceilings. */
final class SaveNearby
{
    /** @param array{enabled: bool, max_per_day: int, max_per_week: int, min_gap_hours: int, skip_if_booked_today: bool, skip_if_visited_days: int} $data */
    public function settings(array $data): NearbySettings
    {
        $caps = NearbyLimits::platform();
        if ($data['max_per_day'] > $caps['max_per_day'] || $data['max_per_week'] > $caps['max_per_week']
            || $data['min_gap_hours'] < $caps['min_gap_hours'] || $data['max_per_week'] < $data['max_per_day']) {
            throw new AppException(ErrorCode::NearbyOutsideLimits);
        }

        return DB::transaction(function () use ($data) {
            $settings = NearbySettings::query()->lockForUpdate()->first() ?? new NearbySettings;
            $before = $settings->exists ? $settings->only(array_keys($data)) : [];
            $settings->fill($data)->save();
            AuditLogger::record('nearby.settings_updated', $settings, $before, $data);

            return $settings;
        });
    }

    /**
     * @param  array{lat: float, lng: float, radius_m: int, title: array{en?: string|null, ar?: string|null}, body: array{en?: string|null, ar?: string|null}, active_from: string, active_until: string, is_active: bool}  $data
     */
    public function zone(Branch $branch, array $data): NearbyZone
    {
        $caps = NearbyLimits::platform();
        if ($data['radius_m'] < NearbyLimits::MIN_RADIUS_M || $data['radius_m'] > $caps['max_radius_m'] || $data['active_from'] >= $data['active_until']) {
            throw new AppException(ErrorCode::NearbyOutsideLimits);
        }
        $clean = fn (array $t): array => array_filter(['en' => trim(strip_tags((string) ($t['en'] ?? ''))), 'ar' => trim(strip_tags((string) ($t['ar'] ?? '')))], fn (string $s) => $s !== '');

        return DB::transaction(function () use ($branch, $data, $clean) {
            $zone = NearbyZone::query()->lockForUpdate()->firstOrNew(['branch_id' => $branch->id]);
            $before = $zone->exists ? $zone->only(['lat', 'lng', 'radius_m', 'is_active']) : [];
            $zone->fill([
                'lat' => round($data['lat'], 7), 'lng' => round($data['lng'], 7), 'radius_m' => $data['radius_m'],
                'title' => $clean($data['title']), 'body' => $clean($data['body']),
                'active_from' => $data['active_from'], 'active_until' => $data['active_until'], 'is_active' => $data['is_active'],
            ])->save();
            AuditLogger::record($before === [] ? 'nearby.zone_created' : 'nearby.zone_updated', $zone, $before, $zone->only(['lat', 'lng', 'radius_m', 'is_active']));

            return $zone;
        });
    }
}
