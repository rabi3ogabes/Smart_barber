<?php

namespace App\Modules\Smart\Support;

use App\Modules\Catalog\Models\Service;
use App\Modules\Smart\Models\QueueEntry;
use App\Modules\Staff\Models\Barber;
use Carbon\CarbonImmutable;

/**
 * Queue entries for the customer app and the boards. Customers see only their own entry (place,
 * how many are ahead, the estimate); staff also see the customer's name, priority and the reason
 * for any manual move.
 */
final class QueuePresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function forCustomer(QueueEntry $e, int $ahead): array
    {
        return self::base($e) + ['ahead' => $ahead];
    }

    /**
     * @param  array{start: CarbonImmutable|null, barber: int|null}|null  $likely
     * @return array<string, mixed>
     */
    public static function forStaff(QueueEntry $e, ?array $likely = null): array
    {
        $e->loadMissing('customer');
        $likelyBarber = $likely['barber'] ?? null;

        return self::base($e) + [
            'customer' => $e->customer === null ? null : ['id' => $e->customer->public_id, 'name' => $e->guest_name ?? $e->customer->name, 'phone' => $e->customer->phone],
            'source' => $e->source,
            'reorder_reason' => $e->reorder_reason,
            'booking' => $e->booking()->value('public_id'),
            'likely_barber' => $likelyBarber === null || $e->assigned_barber_id !== null ? null : self::barber(Barber::query()->find($likelyBarber)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function base(QueueEntry $e): array
    {
        $e->loadMissing(['assignedBarber', 'preferredBarber']);
        $estimate = $e->estimated_start_at === null ? null : CarbonImmutable::instance($e->estimated_start_at);

        return [
            'id' => $e->public_id,
            'status' => $e->status,
            'priority' => $e->priority,
            'position' => $e->status === QueueEntry::WAITING ? $e->position : null,
            'estimated_start_at' => $estimate?->toIso8601ZuluString(),
            'estimated_wait_minutes' => $estimate === null ? null : max(0, (int) ceil(CarbonImmutable::now()->diffInMinutes($estimate, false))),
            'duration_minutes' => $e->duration_minutes,
            'services' => Service::query()->whereIn('id', $e->service_ids)->get()->map(fn (Service $s) => ['id' => $s->public_id, 'name' => $s->getTranslations('name')])->values()->all(),
            'preferred_barber' => self::barber($e->preferredBarber),
            'assigned_barber' => self::barber($e->assignedBarber),
            'joined_at' => $e->joined_at->toIso8601ZuluString(),
            'called_at' => $e->called_at?->toIso8601ZuluString(),
            'started_at' => $e->started_at?->toIso8601ZuluString(),
        ];
    }

    /**
     * @return array{id: string, name: array<string, string>}|null
     */
    public static function barber(?Barber $b): ?array
    {
        return $b === null ? null : ['id' => $b->public_id, 'name' => $b->getTranslations('display_name')];
    }
}
