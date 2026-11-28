<?php

namespace App\Modules\Smart\Support;

use App\Core\Contracts\NotificationChannel;
use App\Core\Tenancy\Models\Branch;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Catalog\Models\BarberService;
use App\Modules\Smart\Events\QueueChanged;
use App\Modules\Smart\Events\QueueEntryUpdated;
use App\Modules\Smart\Models\QueueEntry;
use App\Modules\Staff\Models\Barber;
use App\Modules\Staff\Schedule\ScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Estimates when each walk-in will reach a chair, by placing the line, in order, into the gaps
 * left in each barber's remaining working time today:
 *
 *  - busy time = active bookings (queue walk-ins already in the chair have a booking) and
 *    called-but-not-started entries (assumed to start now on their barber);
 *  - each waiting entry needs its services' catalogue duration (incl. buffers), and goes to its
 *    assigned barber, else its preferred barber, else whichever eligible barber is free first;
 *  - no gap today → no estimate (the app says the salon will confirm).
 *
 * Order: priority (appointment, vip, normal), then position. Positions are renumbered 1..n.
 * Recalculated on every queue change and whenever the branch's bookings change.
 */
final class QueueEstimator
{
    public function __construct(private readonly ScheduleService $schedules, private readonly NotificationChannel $channel) {}

    /**
     * Recomputes and stores the estimate and position of every waiting entry, tells the board and
     * every affected customer, and sends "you're next" once to whoever reaches the front.
     */
    public function recalculate(Branch $branch, ?CarbonImmutable $now = null): void
    {
        $now ??= CarbonImmutable::now();
        $open = $this->ordered($branch);
        $estimates = $this->simulate($branch, $open, $now);

        $changed = [];
        $position = 0;
        foreach ($open as $entry) {
            if ($entry->status !== QueueEntry::WAITING) {
                continue;
            }
            $position++;
            $estimate = $estimates[$entry->id]['start'] ?? null;
            $before = [$entry->position, $entry->estimated_start_at?->toIso8601ZuluString()];
            $entry->forceFill(['position' => $position, 'estimated_start_at' => $estimate])->save();
            if ($before !== [$position, $estimate?->toIso8601ZuluString()]) {
                $changed[] = $entry;
            }
            if ($position === 1 && $entry->next_notified_at === null) {
                $entry->forceFill(['next_notified_at' => $now])->save();
                $entry->loadMissing('customer');
                if ($entry->customer !== null) {
                    $this->channel->notify($entry->customer, 'queue.you_are_next', ['entry' => $entry->public_id, 'estimated_start_at' => $estimate?->toIso8601ZuluString(), 'link' => 'smartbarber://queue']);
                }
            }
        }

        QueueChanged::dispatch($branch);
        foreach ($changed as $entry) {
            QueueEntryUpdated::dispatchFor($entry);
        }
    }

    /**
     * Estimated wait (minutes) for someone joining now with these services; null when no barber
     * has time left today.
     *
     * @param  list<int>  $serviceIds
     */
    public function waitForNewcomer(Branch $branch, array $serviceIds, int $durationMinutes, ?CarbonImmutable $now = null): ?int
    {
        $now ??= CarbonImmutable::now();
        $ghost = new QueueEntry(['service_ids' => $serviceIds, 'duration_minutes' => $durationMinutes, 'status' => QueueEntry::WAITING, 'priority' => 'normal']);
        $ghost->id = 0;
        $start = $this->simulate($branch, $this->ordered($branch)->push($ghost), $now)[0]['start'] ?? null;

        return $start === null ? null : max(0, (int) ceil($now->diffInMinutes($start)));
    }

    /**
     * Open entries in serving order: in the chair, called, then waiting by priority and position.
     *
     * @return Collection<int, QueueEntry>
     */
    public function ordered(Branch $branch): Collection
    {
        $rank = array_flip(QueueEntry::PRIORITIES);
        $stage = [QueueEntry::IN_SERVICE => 0, QueueEntry::CALLED => 1, QueueEntry::WAITING => 2];

        return QueueEntry::query()->where('branch_id', $branch->id)->whereIn('status', QueueEntry::OPEN)->get()
            ->sortBy(fn (QueueEntry $e) => [$stage[$e->status], $rank[$e->priority] ?? 9, $e->position, $e->id])
            ->values();
    }

    /**
     * @param  Collection<int, QueueEntry>  $entries  in serving order
     * @return array<int, array{start: CarbonImmutable|null, barber: int|null}>
     */
    public function simulate(Branch $branch, Collection $entries, CarbonImmutable $now): array
    {
        $today = $now->setTimezone($branch->timezone)->toDateString();
        $barbers = Barber::query()->where('is_bookable', true)
            ->whereHas('branches', fn ($q) => $q->whereKey($branch->id))
            ->whereHas('membership', fn ($q) => $q->where('status', 'active'))
            ->orderBy('sort_order')->orderBy('id')->get();

        // Free gaps per barber: working time from now on, minus bookings.
        $free = [];
        foreach ($barbers as $barber) {
            $gaps = [];
            foreach ($this->schedules->workingIntervals($barber, $branch, $today, $today) as $interval) {
                if ($interval->end->greaterThan($now)) {
                    $gaps[] = [$interval->start->max($now), $interval->end];
                }
            }
            if ($gaps === []) {
                continue;
            }
            $busy = Booking::query()->where('barber_id', $barber->id)->whereIn('status', BookingStatus::ACTIVE)
                ->where('blocked_until', '>', $now)->where('starts_at', '<', end($gaps)[1])
                ->get(['starts_at', 'blocked_until', 'status']);
            foreach ($busy as $b) {
                $end = CarbonImmutable::instance($b->blocked_until)->utc();
                if ($b->status === BookingStatus::InService) {
                    $end = $end->max($now->addMinutes(5)); // running late: free a little after now
                }
                $gaps = self::subtract($gaps, CarbonImmutable::instance($b->starts_at)->utc(), $end);
            }
            $free[$barber->id] = $gaps;
        }

        $performs = BarberService::query()->whereIn('barber_id', array_keys($free))->get()->groupBy('barber_id')
            ->map(fn ($rows) => $rows->pluck('service_id')->all());

        $out = [];
        foreach ($entries as $entry) {
            if ($entry->status === QueueEntry::IN_SERVICE) {
                continue; // its booking is already in the busy time
            }
            $duration = max(5, $entry->duration_minutes);
            $candidates = $entry->assigned_barber_id !== null ? [$entry->assigned_barber_id]
                : ($entry->preferred_barber_id !== null ? [$entry->preferred_barber_id] : array_keys($free));
            $best = null;
            foreach ($candidates as $barberId) {
                if (! isset($free[$barberId]) || array_diff($entry->service_ids, $performs->get($barberId, [])) !== []) {
                    continue;
                }
                if ($entry->status === QueueEntry::CALLED) {
                    $start = $now; // they are walking to the chair
                } else {
                    $start = null;
                    foreach ($free[$barberId] as [$gs, $ge]) {
                        if ($gs->addMinutes($duration)->lessThanOrEqualTo($ge)) {
                            $start = $gs;
                            break;
                        }
                    }
                }
                if ($start !== null && ($best === null || $start->lessThan($best[0]))) {
                    $best = [$start, $barberId];
                }
            }
            if ($best === null) {
                $out[$entry->id] = ['start' => null, 'barber' => null];

                continue;
            }
            [$start, $barberId] = $best;
            $free[$barberId] = self::subtract($free[$barberId], $start, $start->addMinutes($duration));
            $out[$entry->id] = ['start' => $start, 'barber' => $barberId];
        }

        return $out;
    }

    /**
     * @param  list<array{0: CarbonImmutable, 1: CarbonImmutable}>  $gaps
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    private static function subtract(array $gaps, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $out = [];
        foreach ($gaps as [$s, $e]) {
            if ($to->lessThanOrEqualTo($s) || $from->greaterThanOrEqualTo($e)) {
                $out[] = [$s, $e];

                continue;
            }
            if ($from->greaterThan($s)) {
                $out[] = [$s, $from];
            }
            if ($to->lessThan($e)) {
                $out[] = [$to, $e];
            }
        }

        return $out;
    }
}
