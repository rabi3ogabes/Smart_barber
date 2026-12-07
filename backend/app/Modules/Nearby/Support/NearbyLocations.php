<?php

namespace App\Modules\Nearby\Support;

use App\Core\Features\Feature;
use App\Core\Tenancy\Tenancy;
use App\Modules\Nearby\Models\NearbySettings;
use App\Modules\Nearby\Models\NearbyZone;

/**
 * The salon's live zones, for the customer app (to register geofences) and the wallet passes
 * (Apple `locations`, Google class locations). Empty when the add-on or the switch is off.
 */
final class NearbyLocations
{
    /** @return list<array{id: string, branch_id: int, lat: float, lng: float, radius_m: int, title: array<string, string>}> */
    public static function forSalon(int $salonId): array
    {
        if (! Feature::enabled($salonId, Feature::NEARBY_ALERTS)) {
            return [];
        }

        return Tenancy::bypass(function () use ($salonId) {
            $settings = NearbySettings::query()->where('salon_id', $salonId)->first();
            if ($settings === null || ! $settings->enabled) {
                return [];
            }
            $max = NearbyLimits::platform()['max_radius_m'];

            return NearbyZone::query()->where('salon_id', $salonId)->where('is_active', true)->orderBy('id')->limit(20)->get()
                ->map(fn (NearbyZone $z) => [
                    'id' => $z->public_id,
                    'branch_id' => $z->branch_id,
                    'lat' => (float) $z->lat,
                    'lng' => (float) $z->lng,
                    'radius_m' => min($z->radius_m, $max),
                    'title' => array_map('strval', $z->title),
                ])->values()->all();
        });
    }
}
