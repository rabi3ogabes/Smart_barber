<?php

namespace App\Modules\Smart\Events;

use App\Core\Identity\Models\CustomerAccount;
use App\Modules\Customer\Models\Customer;
use App\Modules\Smart\Models\QueueEntry;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * My place in the line changed (position, estimate or status): the customer app refetches it.
 * Ids only, on the customer's private channel.
 */
final class QueueEntryUpdated implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets;

    public string $queue = 'notifications';

    public function __construct(public readonly string $account, public readonly string $entry, public readonly string $status) {}

    public static function dispatchFor(QueueEntry $entry): void
    {
        $accountId = Customer::query()->whereKey($entry->customer_id)->value('customer_account_id');
        $account = $accountId === null ? null : CustomerAccount::query()->whereKey($accountId)->value('public_id');
        if ($account !== null) {
            self::dispatch((string) $account, $entry->public_id, $entry->status);
        }
    }

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('customer.'.$this->account)];
    }

    public function broadcastAs(): string
    {
        return 'queue.updated';
    }

    /** @return array{entry: string, status: string} */
    public function broadcastWith(): array
    {
        return ['entry' => $this->entry, 'status' => $this->status];
    }
}
