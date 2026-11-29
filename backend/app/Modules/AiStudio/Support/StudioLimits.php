<?php

namespace App\Modules\AiStudio\Support;

use App\Core\Contracts\PlanLimits;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Features\Feature;
use App\Core\Features\SalonFeature;
use App\Core\Settings\Settings;
use App\Core\Tenancy\Models\Salon;
use App\Modules\AiStudio\Models\Generation;
use Carbon\CarbonImmutable;

/**
 * Usage limits (risks.md #9): per customer per day (salon setting, default 5) and per salon per
 * calendar month (the plan's `ai_studio` feature limit `generations_per_month`, default 300; 0 =
 * unlimited). Failed generations don't count. Checked inside the request's transaction with the
 * customer row locked, so parallel taps can't overshoot.
 */
final class StudioLimits
{
    public const DEFAULT_DAILY = 5;

    public const DEFAULT_MONTHLY = 300;

    public const DEFAULT_RETENTION_DAYS = 30;

    public static function dailyPerCustomer(Salon $salon): int
    {
        return max(1, (int) Settings::get($salon, 'ai_studio.daily_per_customer', self::DEFAULT_DAILY));
    }

    public static function monthlyPerSalon(Salon $salon): int
    {
        $limits = SalonFeature::query()->where('salon_id', $salon->id)->where('feature_key', Feature::AI_STUDIO)->value('limits');
        $limits = is_string($limits) ? (array) json_decode($limits, true) : (array) $limits;

        return (int) ($limits['generations_per_month'] ?? self::DEFAULT_MONTHLY);
    }

    public static function retentionDays(Salon $salon): int
    {
        return max(1, (int) Settings::get($salon, 'ai_studio.original_retention_days', self::DEFAULT_RETENTION_DAYS));
    }

    /**
     * @return array{daily_limit: int, daily_used: int, monthly_limit: int, monthly_used: int}
     */
    public static function usage(Salon $salon, int $customerId): array
    {
        $tz = $salon->timezone ?: 'Asia/Qatar';
        $day = CarbonImmutable::now($tz)->startOfDay()->utc();
        $month = CarbonImmutable::now($tz)->startOfMonth()->utc();
        $counted = fn () => Generation::query()->where('status', '!=', Generation::FAILED);

        return [
            'daily_limit' => self::dailyPerCustomer($salon),
            'daily_used' => $counted()->where('customer_id', $customerId)->where('created_at', '>=', $day)->count(),
            'monthly_limit' => self::monthlyPerSalon($salon),
            'monthly_used' => $counted()->where('created_at', '>=', $month)->count(),
        ];
    }

    public static function assertCanGenerate(Salon $salon, int $customerId): void
    {
        if (! app(PlanLimits::class)->allows((int) $salon->id, PlanLimits::AI_GENERATIONS)) {
            throw new AppException(ErrorCode::AiStudioMonthlyLimit); // plan allowance used up, or the salon is suspended
        }
        $u = self::usage($salon, $customerId);
        if ($u['monthly_limit'] > 0 && $u['monthly_used'] >= $u['monthly_limit']) {
            throw new AppException(ErrorCode::AiStudioMonthlyLimit);
        }
        if ($u['daily_used'] >= $u['daily_limit']) {
            throw new AppException(ErrorCode::AiStudioDailyLimit, data: ['limit' => $u['daily_limit']]);
        }
    }
}
