<?php

namespace App\Modules\AiStudio\Support;

use App\Modules\Catalog\Models\Service;
use App\Modules\HairHistory\Models\HaircutStyle;
use App\Modules\Staff\Models\Barber;

/**
 * "Book this style": the salon service a style maps to (the style's own `service_id`, else the
 * salon's first active service in a matching category name, else none) and a bookable barber who
 * lists the matching specialty. Suggestions only — booking re-prices and re-checks everything.
 */
final class StyleMapper
{
    private const SPECIALTY = [
        'fade' => 'fade',
        'crop' => 'classic_cut',
        'classic' => 'classic_cut',
        'textured' => 'styling',
        'long' => 'long_hair',
        'beard_trim' => 'beard',
        'beard_shape' => 'beard',
    ];

    /**
     * @return array{service: array{id: string, name: array<string, string>}|null, barber: array{id: string, name: array<string, string>}|null}
     */
    public static function booking(?HaircutStyle $style): array
    {
        if ($style === null) {
            return ['service' => null, 'barber' => null];
        }
        $service = $style->service_id !== null ? Service::query()->where('is_active', true)->find($style->service_id) : null;
        $service ??= Service::query()->where('is_active', true)->where('is_bookable_online', true)->orderBy('sort_order')->orderBy('id')
            ->get()->first(fn (Service $s) => str_contains(strtolower((string) $s->getTranslation('name', 'en')), $style->kind === 'beard' ? 'beard' : 'hair'));
        $specialty = self::SPECIALTY[$style->category] ?? null;
        $barber = $specialty === null ? null : Barber::query()->where('is_bookable', true)->orderBy('sort_order')->orderBy('id')->get()
            ->first(fn (Barber $b) => in_array($specialty, $b->specialties ?? [], true));

        return [
            'service' => $service === null ? null : ['id' => $service->public_id, 'name' => $service->getTranslations('name')],
            'barber' => $barber === null ? null : ['id' => $barber->public_id, 'name' => $barber->getTranslations('display_name')],
        ];
    }
}
