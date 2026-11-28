<?php

namespace App\Modules\Notification\Actions;

use App\Core\Contracts\NotificationChannel;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Customer\Models\Customer;
use App\Modules\Membership\Models\CustomerMembership;
use Carbon\CarbonImmutable;

/**
 * Daily: memberships that will not renew and end in [days] days get one "ending soon" message
 * (deduplicated per membership and end date, so a rerun never repeats it).
 */
final class NotifyExpiringMemberships
{
    public const DAYS = 3;

    public function __construct(private readonly NotificationChannel $notify) {}

    public function __invoke(Salon $salon): int
    {
        $day = CarbonImmutable::now($salon->timezone ?: 'Asia/Qatar')->addDays(self::DAYS)->toDateString();
        $count = 0;
        CustomerMembership::query()->where('status', 'active')->where('auto_renew', false)->whereDate('ends_on', $day)->get()
            ->each(function (CustomerMembership $m) use (&$count) {
                $customer = Customer::query()->find($m->customer_id);
                if ($customer !== null) {
                    $this->notify->notify($customer, 'membership.expiring', ['membership' => $m->public_id, 'dedupe' => 'membership:'.$m->public_id.':'.$m->ends_on->toDateString()]);
                    $count++;
                }
            });

        return $count;
    }
}
