<?php

namespace App\Modules\Billing\Actions;

use App\Core\Contracts\NotificationChannel;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Billing\Models\SalonSubscription;
use App\Modules\Billing\Models\UsageAlert;
use App\Modules\Billing\Support\Entitlements;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;

/**
 * Hourly (`billing:usage-check`): tells the owners once per meter and month when usage reaches 80%
 * (a warning) and 100% (hard-limited features stop; bookings only ever warn).
 */
final class CheckUsage
{
    public function __construct(private readonly NotificationChannel $notify) {}

    public function __invoke(): int
    {
        $sent = 0;
        $salonIds = SalonSubscription::query()->whereIn('status', SalonSubscription::LIVE)->distinct()->pluck('salon_id');
        foreach ($salonIds as $salonId) {
            $salon = Salon::query()->find($salonId);
            if ($salon === null) {
                continue;
            }
            $period = CarbonImmutable::now($salon->timezone ?: 'Asia/Qatar')->format('Y-m');
            foreach (Entitlements::meters((int) $salonId) as $m) {
                $level = $m['percent'] === null ? null : ($m['percent'] >= 100 ? 100 : ($m['percent'] >= 80 ? 80 : null));
                if ($level === null) {
                    continue;
                }
                try {
                    UsageAlert::query()->forceCreate(['salon_id' => $salonId, 'meter' => $m['key'], 'period' => $period, 'level' => $level]);
                } catch (QueryException) {
                    continue; // already told this month
                }
                $this->notify->notify($salon, $level === 100 ? 'billing.limit_reached' : 'billing.usage_warning', [
                    'meter' => ['en' => (string) __("billing.meters.{$m['key']}", [], 'en'), 'ar' => (string) __("billing.meters.{$m['key']}", [], 'ar')],
                    'percent' => (string) $m['percent'], 'dedupe' => "usage:{$m['key']}:{$period}:{$level}",
                ]);
                $sent++;
            }
        }

        return $sent;
    }
}
