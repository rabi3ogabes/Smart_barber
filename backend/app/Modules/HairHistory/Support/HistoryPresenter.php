<?php

namespace App\Modules\HairHistory\Support;

use App\Core\Contracts\StorageService;
use App\Core\Money\Money;
use App\Modules\HairHistory\Models\HaircutStyle;
use App\Modules\HairHistory\Models\HairHistory;
use App\Modules\HairHistory\Models\HairHistoryPhoto;

/**
 * A visit record as staff and customers see it. Photos are short-lived signed URLs to private
 * media; private notes are staff-only. Eager-load `hairStyle`, `beardStyle`, `barber`, `booking`
 * and `photos.media`.
 */
final class HistoryPresenter
{
    public const PHOTO_URL_MINUTES = 10;

    /**
     * @return array<string, mixed>
     */
    public static function forStaff(HairHistory $h, bool $withPhotos, bool $withPrivate): array
    {
        return self::base($h, $withPhotos) + [
            'notes_private' => $withPrivate ? $h->notes_private : null,
            'booking' => $h->booking?->public_id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function forCustomer(HairHistory $h): array
    {
        $booking = $h->booking;

        return self::base($h, true) + [
            'booking' => $booking?->public_id,
            'services' => $booking === null ? [] : $booking->items->map(fn ($i) => $i->getTranslations('name'))->values()->all(),
            'price' => $booking === null ? null : Money::ofMinor($booking->total_amount, $booking->currency),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function style(?HaircutStyle $s): ?array
    {
        return $s === null ? null : ['id' => $s->public_id, 'name' => $s->getTranslations('name'), 'kind' => $s->kind, 'category' => $s->category];
    }

    /**
     * @return array<string, mixed>
     */
    private static function base(HairHistory $h, bool $withPhotos): array
    {
        $storage = app(StorageService::class);

        return [
            'id' => $h->public_id,
            'at' => ($h->booking !== null ? $h->booking->starts_at : $h->created_at)->toIso8601ZuluString(),
            'barber' => $h->barber === null ? null : ['id' => $h->barber->public_id, 'name' => $h->barber->getTranslations('display_name')],
            'hair_style' => self::style($h->hairStyle),
            'beard_style' => self::style($h->beardStyle),
            'guard_numbers' => $h->guard_numbers ?? (object) [],
            'length_notes' => $h->length_notes,
            'products_used' => $h->products_used ?? [],
            'notes_visible' => $h->notes_visible,
            'photos' => $withPhotos ? $h->photos->filter(fn (HairHistoryPhoto $p) => $p->media !== null)->map(fn (HairHistoryPhoto $p) => [
                'id' => $p->id,
                'angle' => $p->angle,
                'url' => $storage->temporaryUrl($p->media, self::PHOTO_URL_MINUTES),
            ])->values()->all() : [],
            'photo_count' => $h->photos->count(),
        ];
    }
}
