<?php

namespace App\Modules\Smart\Events;

use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Booking\Events\BookingChanged;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * The branch's walk-in line changed: the board (dashboard, staff app) refetches. Ids only, on the
 * same private branch channel as booking updates.
 */
final class QueueChanged implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets;

    public string $queue = 'notifications';

    public readonly string $salonId;

    public readonly string $branchId;

    public function __construct(Branch $branch)
    {
        $this->salonId = (string) Salon::query()->whereKey($branch->salon_id)->value('public_id');
        $this->branchId = $branch->public_id;
    }

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel(BookingChanged::channelName($this->salonId, $this->branchId))];
    }

    public function broadcastAs(): string
    {
        return 'queue.changed';
    }

    /** @return array{branch: string} */
    public function broadcastWith(): array
    {
        return ['branch' => $this->branchId];
    }
}
