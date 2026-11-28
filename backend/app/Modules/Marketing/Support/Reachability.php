<?php

namespace App\Modules\Marketing\Support;

use App\Modules\Customer\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Which customers a marketing message can legally reach on a channel (ADR-016): in-app and push
 * need the app with "Offers" switched on; WhatsApp, SMS and email need a marketing opt-in in the
 * consent ledger that wasn't followed by an opt-out, and no opt-out of the channel. Used for the
 * live "reachable" count; the hub re-checks every message.
 */
final class Reachability
{
    /**
     * @param  Builder<Customer>  $q
     * @return Builder<Customer>
     */
    public static function scope(Builder $q, string $channel): Builder
    {
        if (! in_array($channel, ['in_app', 'push', 'email', 'whatsapp', 'sms'], true)) {
            return $q->whereRaw('1 = 0');
        }
        if (in_array($channel, ['in_app', 'push'], true)) {
            $q->whereNotNull('customer_account_id')->whereExists(fn (QueryBuilder $a) => $a->select(DB::raw(1))->from('customer_accounts')
                ->whereColumn('customer_accounts.id', 'customers.customer_account_id')
                ->whereRaw("JSON_EXTRACT(customer_accounts.notification_preferences, '$.offers') = true"));
            if ($channel === 'push') {
                $q->whereExists(fn (QueryBuilder $d) => $d->select(DB::raw(1))->from('devices')->where('devices.owner_type', 'customer_account')
                    ->whereColumn('devices.owner_id', 'customers.customer_account_id')->where('devices.app', 'customer'));
            }

            return $q;
        }
        if ($channel === 'email') {
            $q->whereNotNull('email');
        }

        return $q->whereRaw(self::latest('marketing', $channel).' = ?', ['opt_in'])
            ->whereRaw('coalesce('.self::latest('all', $channel).", 'none') != ?", ['opt_out']);
    }

    private static function latest(string $scope, string $channel): string
    {
        return "(select cc.action from communication_consents cc where cc.customer_id = customers.id and cc.channel = '{$channel}' and cc.scope = '{$scope}' order by cc.id desc limit 1)";
    }
}
