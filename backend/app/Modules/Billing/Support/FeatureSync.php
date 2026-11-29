<?php

namespace App\Modules\Billing\Support;

use App\Core\Contracts\PlanLimits;
use App\Core\Features\Feature;
use App\Core\Features\SalonFeature;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Billing\Models\PlanFeature;
use App\Modules\Billing\Models\SalonSubscription;

/**
 * Computes salon_features from the subscription (ADR-019): plan features ∪ active add-ons, with the
 * Super Admin's overrides (source = override) always winning. Rows are written with source plan or
 * addon; Feature::enabled() reads them as before, so no module changed how it asks.
 *
 * Feature limits that other modules read are written onto the rows: ai_studio
 * generations_per_month (from the plan's ai_generations_per_month, add-ons included; 0 = unlimited)
 * and the plan's own per-feature limits (e.g. assistant questions_per_month).
 *
 * A cancelled subscription grants nothing. Suspended keeps its features: the dashboard is read-only
 * and the history stays visible, but nothing new is created.
 */
final class FeatureSync
{
    public const OVERRIDE = 'override';

    public function __invoke(int $salonId): void
    {
        $sub = Entitlements::subscription($salonId);
        if ($sub === null) {
            return; // unbilled salon: features stay as they were set by hand
        }
        $salon = Salon::query()->findOrFail($salonId);
        $wanted = $this->wanted($sub);
        $limits = Entitlements::limits($salonId) ?? [];

        Tenancy::runAs($salon, function () use ($wanted, $limits) {
            $rows = SalonFeature::query()->get()->keyBy('feature_key');
            foreach (Feature::all() as $key) {
                $row = $rows->get($key);
                if ($row !== null && $row->source === self::OVERRIDE) {
                    continue;
                }
                $grant = $wanted[$key] ?? null;
                if ($grant === null) {
                    if ($row !== null && $row->enabled) {
                        $row->forceFill(['enabled' => false, 'source' => 'plan', 'limits' => null])->save();
                    }

                    continue;
                }
                $featureLimits = $grant['limits'];
                if ($key === Feature::AI_STUDIO) {
                    $featureLimits['generations_per_month'] = $limits[PlanLimits::AI_GENERATIONS] ?? 0;
                }
                SalonFeature::query()->updateOrCreate(['feature_key' => $key], ['enabled' => true, 'source' => $grant['source'], 'limits' => $featureLimits ?: null]);
            }
        });
    }

    /**
     * @return array<string, array{source: string, limits: array<string, int>}>
     */
    public function wanted(SalonSubscription $sub): array
    {
        if ($sub->status === SalonSubscription::CANCELLED) {
            return [];
        }
        $out = [];
        foreach (PlanFeature::query()->where('plan_id', $sub->plan_id)->get() as $f) {
            $out[$f->feature_key] = ['source' => 'plan', 'limits' => (array) ($f->limits ?? [])];
        }
        foreach ($sub->activeAddons()->with('addon')->get() as $row) {
            $key = $row->addon?->feature_key;
            if ($key !== null && ! isset($out[$key])) {
                $out[$key] = ['source' => 'addon', 'limits' => []];
            }
        }

        return $out;
    }
}
