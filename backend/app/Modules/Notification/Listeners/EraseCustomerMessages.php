<?php

namespace App\Modules\Notification\Listeners;

use App\Modules\Customer\Events\CustomerAnonymising;
use Illuminate\Support\Facades\DB;

/**
 * Account deletion (Phase 15 audit, DATA-03): the messages sent to the customer keep their delivery
 * facts (event, channel, status, times — needed for campaign reports) but lose what they said and
 * the personal variables; the in-app inbox is deleted.
 */
final class EraseCustomerMessages
{
    public function handle(CustomerAnonymising $event): void
    {
        $type = $event->customer->getMorphClass();
        $id = $event->customer->id;
        DB::table('notification_logs')->where('notifiable_type', $type)->where('notifiable_id', $id)
            ->update(['variables' => '{}', 'rendered' => null, 'error' => null, 'updated_at' => now()]);
        DB::table('notifications')->where('notifiable_type', $type)->where('notifiable_id', $id)->delete();
    }
}
