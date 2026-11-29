<?php

namespace App\Modules\Smart\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Contracts\NotificationChannel;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Settings\Settings;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Booking\Actions\CancelBooking;
use App\Modules\Booking\Actions\ChangeBookingStatus;
use App\Modules\Booking\Actions\CreateBooking;
use App\Modules\Booking\Availability\EligibleBarbers;
use App\Modules\Booking\Enums\BookingSource;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Support\Selection;
use App\Modules\Catalog\Models\BarberService;
use App\Modules\Catalog\Models\Service;
use App\Modules\Customer\Models\Customer;
use App\Modules\Smart\Models\QueueEntry;
use App\Modules\Smart\Support\QueueEstimator;
use App\Modules\Staff\Models\Barber;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The walk-in line at a branch. Every change locks the branch row (so two receptionists can't
 * both call the same person), then re-estimates the whole line and tells the board and the
 * customers affected. Starting service creates a normal booking (source `queue`) so the chair is
 * blocked, the barber's day shows it, and the till and haircut history work as for any visit.
 */
final class ManageQueue
{
    public const MAX_WAITING_DEFAULT = 30;

    public function __construct(
        private readonly QueueEstimator $estimator,
        private readonly NotificationChannel $channel,
        private readonly CreateBooking $createBooking,
        private readonly ChangeBookingStatus $status,
        private readonly CancelBooking $cancelBooking,
    ) {}

    /**
     * @param  list<int>  $serviceIds
     */
    public function join(Branch $branch, Customer $customer, array $serviceIds, ?Barber $preferred, string $source, string $priority = 'normal', ?string $guestName = null): QueueEntry
    {
        if (Salon::query()->whereKey($branch->salon_id)->value('status') !== Salon::STATUS_ACTIVE) {
            throw new AppException(ErrorCode::SalonSuspended); // ADR-019: no new visits while suspended
        }

        return $this->locked($branch, function () use ($branch, $customer, $serviceIds, $preferred, $source, $priority, $guestName) {
            if (QueueEntry::query()->where('customer_id', $customer->id)->whereIn('status', QueueEntry::OPEN)->exists()) {
                throw new AppException(ErrorCode::QueueAlreadyJoined);
            }
            $services = Service::query()->whereIn('id', $serviceIds)->where('is_active', true)->get();
            if ($services->count() !== count(array_unique($serviceIds)) || $services->isEmpty()) {
                throw new AppException(ErrorCode::CatalogSelectionInvalid, errors: ['services' => [ErrorCode::CatalogSelectionInvalid->message()]]);
            }
            $eligible = EligibleBarbers::for($branch, $serviceIds);
            if ($eligible->isEmpty() || ($preferred !== null && ! $eligible->contains('id', $preferred->id))) {
                throw new AppException(ErrorCode::BarberNotEligible);
            }
            $max = (int) Settings::get(Salon::query()->findOrFail($branch->salon_id), 'smart.queue.max_waiting', self::MAX_WAITING_DEFAULT);
            if (QueueEntry::query()->where('branch_id', $branch->id)->where('status', QueueEntry::WAITING)->count() >= $max) {
                throw new AppException(ErrorCode::QueueFull);
            }
            $duration = (int) $services->sum(fn (Service $s) => $s->duration_minutes + $s->buffer_minutes);
            if ($this->estimator->waitForNewcomer($branch, $serviceIds, $duration) === null) {
                throw new AppException(ErrorCode::QueueClosed); // no barber has room for this today
            }

            return QueueEntry::query()->create([
                'branch_id' => $branch->id,
                'customer_id' => $customer->id,
                'guest_name' => $guestName,
                'service_ids' => array_values(array_unique($serviceIds)),
                'preferred_barber_id' => $preferred?->id,
                'status' => QueueEntry::WAITING,
                'priority' => $priority,
                'position' => (int) QueueEntry::query()->where('branch_id', $branch->id)->max('position') + 1,
                'duration_minutes' => $duration,
                'joined_at' => now(),
                'source' => $source,
            ]);
        });
    }

    /** The customer leaves, or the salon marks them as gone. */
    public function leave(QueueEntry $entry): QueueEntry
    {
        return $this->transition($entry, [QueueEntry::WAITING, QueueEntry::CALLED], function (QueueEntry $e) {
            $e->forceFill(['status' => QueueEntry::LEFT, 'left_at' => now()])->save();
        });
    }

    /**
     * Calls the first person in line [barber] can serve (assigned to them, or unassigned and not
     * waiting for someone else). Null when nobody in line fits.
     */
    public function callNext(Branch $branch, Barber $barber): ?QueueEntry
    {
        $called = $this->locked($branch, function () use ($branch, $barber) {
            $performs = BarberService::query()->where('barber_id', $barber->id)->pluck('service_id')->all();
            $next = $this->estimator->ordered($branch)->first(fn (QueueEntry $e) => $e->status === QueueEntry::WAITING
                && in_array($e->assigned_barber_id ?? $e->preferred_barber_id ?? $barber->id, [$barber->id], true)
                && array_diff($e->service_ids, $performs) === []);
            if ($next === null) {
                return null;
            }
            $this->markCalled($next, $barber);

            return $next;
        });

        return $called;
    }

    /** Calls a specific entry to [barber]. */
    public function call(QueueEntry $entry, Barber $barber): QueueEntry
    {
        return $this->transition($entry, [QueueEntry::WAITING], function (QueueEntry $e) use ($barber) {
            $this->assertPerforms($barber, $e);
            $this->markCalled($e, $barber);
        });
    }

    public function assign(QueueEntry $entry, ?Barber $barber): QueueEntry
    {
        return $this->transition($entry, [QueueEntry::WAITING, QueueEntry::CALLED], function (QueueEntry $e) use ($barber) {
            if ($barber !== null) {
                $this->assertPerforms($barber, $e);
            } elseif ($e->status === QueueEntry::CALLED) {
                throw new AppException(ErrorCode::QueueInvalidTransition); // a called walk-in keeps their barber
            }
            $e->forceFill(['assigned_barber_id' => $barber?->id])->save();
        });
    }

    /**
     * Into the chair: books the time from now with the assigned barber (the booking engine's own
     * lock and checks, outside the queue lock), starts the service, then claims the entry. If
     * someone else moved the entry meanwhile, the new booking is cancelled again.
     */
    public function start(QueueEntry $entry, ?Model $actor): QueueEntry
    {
        $entry = QueueEntry::query()->findOrFail($entry->id);
        if (! in_array($entry->status, [QueueEntry::WAITING, QueueEntry::CALLED], true)) {
            throw new AppException(ErrorCode::QueueInvalidTransition);
        }
        $barber = $entry->assigned_barber_id === null ? null : Barber::query()->find($entry->assigned_barber_id);
        if ($barber === null) {
            throw new AppException(ErrorCode::BarberNotEligible);
        }
        $branch = Branch::query()->findOrFail($entry->branch_id);
        $selection = new Selection(Service::query()->whereIn('id', $entry->service_ids)->get()->all());
        $booking = ($this->createBooking)($branch, $entry->customer()->firstOrFail(), $selection, CarbonImmutable::now(), BookingSource::Queue, $barber, $actor);
        $booking = $this->status->startService($this->status->markArrived($booking, $actor), $actor);

        try {
            return $this->transition($entry, [QueueEntry::WAITING, QueueEntry::CALLED], function (QueueEntry $e) use ($booking) {
                $e->forceFill(['status' => QueueEntry::IN_SERVICE, 'started_at' => now(), 'booking_id' => $booking->id, 'called_at' => $e->called_at ?? now()])->save();
            });
        } catch (AppException $e) {
            ($this->cancelBooking)($booking, $actor, 'queue entry already moved', overridePolicy: true);

            throw $e;
        }
    }

    /** Done: completes the visit's booking (the till and history follow as for any booking). */
    public function finish(QueueEntry $entry, ?Model $actor): QueueEntry
    {
        return $this->transition($entry, [QueueEntry::IN_SERVICE], function (QueueEntry $e) use ($actor) {
            $booking = $e->booking_id === null ? null : Booking::query()->find($e->booking_id);
            if ($booking !== null && $booking->status === BookingStatus::InService) {
                $this->status->complete($booking, $actor);
            }
            $e->forceFill(['status' => QueueEntry::DONE, 'finished_at' => now()])->save();
        });
    }

    /** Moves a waiting entry to [position] among the waiting (1 = front). A reason is required and audited. */
    public function reorder(QueueEntry $entry, int $position, string $reason, ?Model $actor): QueueEntry
    {
        return $this->transition($entry, [QueueEntry::WAITING], function (QueueEntry $e) use ($position, $reason, $actor) {
            $branch = Branch::query()->findOrFail($e->branch_id);
            $waiting = $this->estimator->ordered($branch)->filter(fn (QueueEntry $x) => $x->status === QueueEntry::WAITING && $x->id !== $e->id)->values();
            $position = max(1, min($position, $waiting->count() + 1));
            $before = $e->position;
            $neighbour = $waiting->get($position - 1) ?? $waiting->last();
            // Moving ahead of someone also takes their priority, so the order really changes.
            $priority = $neighbour !== null && $position <= $waiting->count() ? $neighbour->priority : $e->priority;
            $waiting->splice($position - 1, 0, [$e]);
            foreach ($waiting->values() as $i => $x) {
                $x->forceFill(['position' => $i + 1])->save();
            }
            $e->forceFill(['priority' => $priority, 'reorder_reason' => $reason])->save();
            AuditLogger::record('queue.reordered', $e, ['position' => $before], ['position' => $position, 'reason' => $reason], $e->salon_id, $actor);
        });
    }

    /** Keeps the line in step when a queue booking is completed, cancelled or missed elsewhere. */
    public function syncFromBooking(Booking $booking): void
    {
        $entry = QueueEntry::query()->where('booking_id', $booking->id)->whereIn('status', QueueEntry::OPEN)->first();
        if ($entry === null) {
            return;
        }
        match ($booking->status) {
            BookingStatus::Completed => $entry->forceFill(['status' => QueueEntry::DONE, 'finished_at' => now()])->save(),
            BookingStatus::Cancelled, BookingStatus::NoShow => $entry->forceFill(['status' => QueueEntry::LEFT, 'left_at' => now()])->save(),
            default => null,
        };
    }

    private function markCalled(QueueEntry $e, Barber $barber): void
    {
        $e->forceFill(['status' => QueueEntry::CALLED, 'called_at' => now(), 'assigned_barber_id' => $barber->id])->save();
        $e->loadMissing('customer');
        if ($e->customer !== null) {
            $this->channel->notify($e->customer, 'queue.called', [
                'entry' => $e->public_id,
                'barber' => $barber->getTranslations('display_name'),
                'link' => 'smartbarber://queue',
            ]);
        }
    }

    private function assertPerforms(Barber $barber, QueueEntry $e): void
    {
        $performs = BarberService::query()->where('barber_id', $barber->id)->pluck('service_id')->all();
        $atBranch = $barber->branches()->whereKey($e->branch_id)->exists();
        if (! $atBranch || array_diff($e->service_ids, $performs) !== []) {
            throw new AppException(ErrorCode::BarberNotEligible);
        }
    }

    /**
     * @param  list<string>  $from
     * @param  Closure(QueueEntry): void  $change
     */
    private function transition(QueueEntry $entry, array $from, Closure $change): QueueEntry
    {
        $branch = Branch::query()->findOrFail($entry->branch_id);

        return $this->locked($branch, function () use ($entry, $from, $change) {
            $fresh = QueueEntry::query()->lockForUpdate()->findOrFail($entry->id);
            if (! in_array($fresh->status, $from, true)) {
                throw new AppException(ErrorCode::QueueInvalidTransition);
            }
            $change($fresh);

            return $fresh;
        });
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    private function locked(Branch $branch, Closure $work): mixed
    {
        return DB::transaction(function () use ($branch, $work) {
            Branch::query()->whereKey($branch->id)->lockForUpdate()->first();
            $result = $work();
            $this->estimator->recalculate($branch);

            return $result instanceof QueueEntry ? $result->refresh() : $result;
        });
    }
}
