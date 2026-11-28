<?php

namespace App\Modules\AiStudio\Events;

use App\Core\Identity\Models\CustomerAccount;
use App\Modules\AiStudio\Models\Generation;
use App\Modules\Customer\Models\Customer;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A try-on finished (succeeded or failed): pushed on the customer's private channel so the app stops
 * polling. Ids only — the app fetches the result through the authorised API.
 */
final class GenerationFinished implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets;

    public string $queue = 'notifications';

    public string $account = '';

    public function __construct(public readonly Generation $generation)
    {
        $accountId = Customer::withTrashed()->whereKey($generation->customer_id)->value('customer_account_id');
        $this->account = (string) CustomerAccount::query()->whereKey($accountId)->value('public_id');
    }

    /**
     * @return list<PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return $this->account === '' ? [] : [new PrivateChannel('customer.'.$this->account)];
    }

    public function broadcastAs(): string
    {
        return 'ai.generation.finished';
    }

    /**
     * @return array{generation: string, status: string}
     */
    public function broadcastWith(): array
    {
        return ['generation' => $this->generation->public_id, 'status' => $this->generation->status];
    }
}
