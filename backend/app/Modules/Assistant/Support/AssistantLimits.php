<?php

namespace App\Modules\Assistant\Support;

use App\Core\Features\Feature;
use App\Core\Features\SalonFeature;
use App\Core\Settings\Settings;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Assistant\Models\AssistantConversation;
use App\Modules\Assistant\Models\AssistantMessage;
use Carbon\CarbonImmutable;

/**
 * Usage limits (ADR-017): questions per user per day (salon setting `assistant.daily_per_user`,
 * default 30) and per salon per month (the plan's `assistant` limit `questions_per_month`,
 * default 500; 0 = unlimited). Days and months are the salon's local calendar.
 */
final class AssistantLimits
{
    public const DEFAULT_DAILY = 30;

    public const DEFAULT_MONTHLY = 500;

    public static function dailyPerUser(Salon $salon): int
    {
        return max(1, (int) Settings::get($salon, 'assistant.daily_per_user', self::DEFAULT_DAILY));
    }

    public static function monthlyPerSalon(Salon $salon): int
    {
        $limits = SalonFeature::query()->where('salon_id', $salon->id)->where('feature_key', Feature::ASSISTANT)->value('limits');
        $limits = is_string($limits) ? (array) json_decode($limits, true) : (array) $limits;

        return (int) ($limits['questions_per_month'] ?? self::DEFAULT_MONTHLY);
    }

    /** @return array{daily_limit: int, daily_used: int, monthly_limit: int, monthly_used: int} */
    public static function usage(Salon $salon, int $userId): array
    {
        $tz = $salon->timezone ?: 'Asia/Qatar';
        $questions = fn () => AssistantMessage::query()->where('role', AssistantMessage::USER);

        return [
            'daily_limit' => self::dailyPerUser($salon),
            'daily_used' => $questions()->whereIn('conversation_id', AssistantConversation::query()->where('user_id', $userId)->select('id'))
                ->where('created_at', '>=', CarbonImmutable::now($tz)->startOfDay()->utc())->count(),
            'monthly_limit' => self::monthlyPerSalon($salon),
            'monthly_used' => $questions()->where('created_at', '>=', CarbonImmutable::now($tz)->startOfMonth()->utc())->count(),
        ];
    }
}
