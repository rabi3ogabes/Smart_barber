<?php

namespace App\Modules\Billing\Support;

use App\Core\Contracts\PlanLimits;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Billing\Models\SalonSubscription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * What a salon's subscription allows and how much of it is used (ADR-019).
 *
 * Limits = plan limits + active add-on limits, then the Super Admin's per-salon overrides win.
 * null = unlimited. A salon with no subscription row has no limits at all (unbilled salons from
 * before Phase 14, and local demo data).
 *
 * Usage comes from ledgers and live counts, never from a stored counter: branches and staff seats
 * are counted, AI generations and WhatsApp messages are the month's `usage_records`, storage is the
 * sum of `media.size_bytes`, bookings are the month's bookings (warning only, never a stop).
 */
final class Entitlements implements PlanLimits
{
    public const KEYS = [self::BRANCHES, self::STAFF_SEATS, self::BOOKINGS, self::AI_GENERATIONS, self::WHATSAPP, self::STORAGE];

    /** Limits that stop the action at 100%. Bookings only ever warn. */
    public const HARD = [self::BRANCHES, self::STAFF_SEATS, self::AI_GENERATIONS, self::WHATSAPP, self::STORAGE];

    public const GB = 1073741824;

    public static function subscription(int $salonId): ?SalonSubscription
    {
        return SalonSubscription::query()->where('salon_id', $salonId)->latest('id')->first();
    }

    /**
     * @return array<string, int|null>|null null when the salon is unbilled
     */
    public static function limits(int $salonId): ?array
    {
        $sub = self::subscription($salonId);
        if ($sub === null) {
            return null;
        }
        $plan = $sub->plan()->first();
        $planLimits = $plan === null ? [] : $plan->limits;
        $limits = [];
        foreach (self::KEYS as $k) {
            $limits[$k] = isset($planLimits[$k]) ? (int) $planLimits[$k] : null;
        }
        foreach ($sub->activeAddons()->with('addon')->get() as $row) {
            foreach ((array) ($row->addon->limits ?? []) as $k => $v) {
                if (array_key_exists($k, $limits) && $limits[$k] !== null) {
                    $limits[$k] += (int) $v; // an add-on tops up a limited allowance
                }
            }
        }
        $overrides = (array) json_decode((string) DB::table('salon_subscriptions')->where('id', $sub->id)->value('limit_overrides'), true);
        foreach ($overrides as $k => $v) {
            if (array_key_exists($k, $limits)) {
                $limits[$k] = $v === null ? null : (int) $v;
            }
        }

        return $limits;
    }

    /**
     * Current usage per limit key (storage in bytes).
     *
     * @return array<string, int>
     */
    public static function usage(int $salonId): array
    {
        $salon = Salon::query()->find($salonId);
        $month = CarbonImmutable::now($salon?->timezone ?: 'Asia/Qatar')->startOfMonth()->utc();
        $meter = fn (string $m) => (int) DB::table('usage_records')->where('salon_id', $salonId)->where('meter', $m)->where('occurred_at', '>=', $month)->sum('quantity');

        return [
            self::BRANCHES => DB::table('branches')->where('salon_id', $salonId)->where('is_active', true)->whereNull('deleted_at')->count(),
            self::STAFF_SEATS => DB::table('salon_user')->where('salon_id', $salonId)->whereIn('status', ['active', 'invited'])->count()
                + DB::table('staff_invitations')->where('salon_id', $salonId)->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now())->count(),
            self::BOOKINGS => DB::table('bookings')->where('salon_id', $salonId)->where('created_at', '>=', $month)->count(),
            self::AI_GENERATIONS => $meter('ai_generation'),
            self::WHATSAPP => $meter('whatsapp_message'),
            self::STORAGE => (int) DB::table('media')->where('salon_id', $salonId)->whereNull('deleted_at')->sum('size_bytes'),
        ];
    }

    /**
     * One row per limit: used, limit (same unit), percent and level (ok, warning ≥ 80%, reached ≥ 100%).
     *
     * @return list<array{key: string, used: int, limit: int|null, percent: int|null, level: string, hard: bool, monthly: bool}>
     */
    public static function meters(int $salonId): array
    {
        $limits = self::limits($salonId) ?? array_fill_keys(self::KEYS, null);
        $usage = self::usage($salonId);
        $rows = [];
        foreach (self::KEYS as $k) {
            $limit = $limits[$k] === null ? null : ($k === self::STORAGE ? $limits[$k] * self::GB : $limits[$k]);
            // A zero allowance means "not in this plan" (e.g. WhatsApp on Starter): not a limit
            // being reached, so it never warns; the hard stop still applies.
            $percent = $limit === null || $limit === 0 ? null : intdiv($usage[$k] * 100, $limit);
            $rows[] = [
                'key' => $k, 'used' => $usage[$k], 'limit' => $limit, 'percent' => $percent, 'hard' => in_array($k, self::HARD, true),
                'monthly' => str_ends_with($k, '_per_month'),
                'level' => $limit === 0 ? 'not_included' : ($percent === null ? 'ok' : ($percent >= 100 ? 'reached' : ($percent >= 80 ? 'warning' : 'ok'))),
            ];
        }

        return $rows;
    }

    public function allows(int $salonId, string $limit, int $quantity = 1): bool
    {
        if (! in_array($limit, self::HARD, true)) {
            return true; // bookings: never blocked
        }
        $sub = self::subscription($salonId);
        if ($sub === null) {
            return true;
        }
        if (in_array($limit, [self::AI_GENERATIONS, self::WHATSAPP], true) && ! $sub->isLive()) {
            return false; // a suspended or cancelled salon runs up no metered costs
        }
        $max = (self::limits($salonId) ?? [])[$limit] ?? null;
        if ($max === null) {
            return true;
        }
        $max = $limit === self::STORAGE ? $max * self::GB : $max;

        return self::usage($salonId)[$limit] + $quantity <= $max;
    }

    public function assertCanAdd(int $salonId, string $limit, int $quantity = 1): void
    {
        if (! $this->allows($salonId, $limit, $quantity)) {
            throw new AppException(ErrorCode::PlanLimitReached, data: ['limit' => $limit]);
        }
    }
}
