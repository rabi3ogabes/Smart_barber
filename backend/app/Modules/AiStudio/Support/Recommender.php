<?php

namespace App\Modules\AiStudio\Support;

use App\Modules\HairHistory\Models\FavouriteStyle;
use App\Modules\HairHistory\Models\HaircutStyle;
use App\Modules\HairHistory\Models\HairHistory;
use App\Modules\HairHistory\Support\HistoryPresenter;

/**
 * "Which style suits me?" — scores the salon's own hair styles (with attributes) against the
 * customer's answers and history, and returns a top pick plus up to two alternatives with short
 * reasons. Deterministic and explainable: every reason states a fact that matched (rule 10 — no
 * invented claims). Always labelled as a suggestion, never a certainty.
 *
 * Score: length 3, maintenance 2 (1 if one step away), vibe 2, a favourite +1, worn before +1.
 */
final class Recommender
{
    public const LEVELS = ['low' => 0, 'medium' => 1, 'high' => 2];

    /**
     * @param  array{maintenance: string, length: string, vibe: string}  $answers
     * @return array{label: array<string, string>, top: array<string, mixed>|null, alternatives: list<array<string, mixed>>}
     */
    public function recommend(int $customerId, array $answers): array
    {
        $favourites = FavouriteStyle::query()->where('customer_id', $customerId)->pluck('haircut_style_id')->all();
        $worn = HairHistory::query()->where('customer_id', $customerId)->whereNotNull('hair_style_id')->pluck('hair_style_id')->unique()->all();
        $ranked = HaircutStyle::query()->where('is_active', true)->where('kind', 'hair')->whereNotNull('traits')->orderBy('sort_order')->orderBy('id')->get()
            ->map(function (HaircutStyle $s) use ($answers, $favourites, $worn) {
                $a = $s->traits ?? [];
                $facts = [];
                $score = 0;
                if (($a['length'] ?? null) === $answers['length']) {
                    $score += 3;
                    $facts[] = 'length_'.$answers['length'];
                }
                $gap = abs((self::LEVELS[$a['maintenance'] ?? ''] ?? 9) - (self::LEVELS[$answers['maintenance']] ?? 9));
                if ($gap === 0) {
                    $score += 2;
                    $facts[] = 'maintenance_'.$answers['maintenance'];
                } elseif ($gap === 1) {
                    $score += 1;
                }
                if (($a['vibe'] ?? null) === $answers['vibe']) {
                    $score += 2;
                    $facts[] = 'vibe_'.$answers['vibe'];
                }
                if (in_array($s->id, $favourites, true)) {
                    $score += 1;
                    $facts[] = 'favourite';
                }
                if (in_array($s->id, $worn, true)) {
                    $score += 1;
                    $facts[] = 'worn_before';
                }

                return ['style' => $s, 'score' => $score, 'facts' => $facts];
            })
            ->filter(fn (array $r) => $r['score'] >= 3)
            ->sortByDesc('score')->values();

        $present = fn (array $r) => [
            'style' => HistoryPresenter::style($r['style']),
            'score' => $r['score'],
            'reasons' => self::reasons($r['facts']),
            'booking' => StyleMapper::booking($r['style']),
        ];

        return [
            'label' => self::label(),
            'top' => $ranked->isEmpty() ? null : $present($ranked[0]),
            'alternatives' => $ranked->slice(1, 2)->map($present)->values()->all(),
        ];
    }

    /**
     * "Suggested based on your preferences and the photo provided" — on every recommendation.
     *
     * @return array<string, string>
     */
    public static function label(): array
    {
        return ['en' => (string) __('ui.ai.suggested_label', [], 'en'), 'ar' => (string) __('ui.ai.suggested_label', [], 'ar')];
    }

    /**
     * @param  list<string>  $facts
     * @return array<string, list<string>>
     */
    private static function reasons(array $facts): array
    {
        $out = [];
        foreach (['en', 'ar'] as $lang) {
            $out[$lang] = array_map(fn (string $f) => __('ui.ai.reason.'.$f, [], $lang), array_slice($facts, 0, 3));
        }

        return $out;
    }
}
