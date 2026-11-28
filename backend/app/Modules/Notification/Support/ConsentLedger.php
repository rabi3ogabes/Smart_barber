<?php

namespace App\Modules\Notification\Support;

use App\Modules\Customer\Models\Customer;
use App\Modules\Notification\Models\CommunicationConsent;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads and appends the consent ledger. Opting out of `all` on a channel (e.g. "STOP" on
 * WhatsApp) also stops marketing there; opting in to marketing needs `all` not to be opted out.
 */
final class ConsentLedger
{
    /** Latest decision for a channel and scope: true (opted in), false (opted out), null (never asked). */
    public static function latest(int $customerId, string $channel, string $scope): ?bool
    {
        $row = CommunicationConsent::query()->where('customer_id', $customerId)->where('channel', $channel)->where('scope', $scope)->latest('id')->first();

        return $row === null ? null : $row->action === 'opt_in';
    }

    /** May this channel carry messages to the customer at all (not opted out)? */
    public static function allows(int $customerId, string $channel): bool
    {
        return self::latest($customerId, $channel, 'all') !== false;
    }

    /** Marketing on this channel needs an explicit opt-in, and no opt-out of the channel. */
    public static function allowsMarketing(int $customerId, string $channel): bool
    {
        return self::allows($customerId, $channel) && self::latest($customerId, $channel, 'marketing') === true;
    }

    public static function record(Customer $customer, string $channel, string $scope, bool $optIn, string $source, ?Model $actor = null): CommunicationConsent
    {
        return CommunicationConsent::query()->create([
            'customer_id' => $customer->id,
            'channel' => $channel,
            'scope' => $scope,
            'action' => $optIn ? 'opt_in' : 'opt_out',
            'source' => $source,
            'actor_type' => $actor?->getMorphClass(),
            'actor_id' => $actor?->getKey(),
        ]);
    }
}
