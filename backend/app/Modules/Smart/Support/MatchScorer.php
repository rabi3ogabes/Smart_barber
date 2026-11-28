<?php

namespace App\Modules\Smart\Support;

/**
 * The arithmetic of a barber "match" (ADR-015), kept pure so the weights are unit-tested.
 *
 * Each factor is a value from 0 to 1 (or null when it doesn't apply to this request, e.g. no
 * visit history for a new customer). The score is the weighted average of the factors that
 * apply, as a whole number from 0 to 100. The reasons shown are the factors that contributed
 * most, and only facts that are true (value ≥ 0.5). It is a "match", not a scientific measure.
 */
final class MatchScorer
{
    public const FACTORS = ['specialty', 'history', 'preferred', 'rating', 'availability', 'load'];

    /** Default weights (settings `smart.matching.weights` overrides any of them). */
    public const DEFAULT_WEIGHTS = ['specialty' => 25, 'history' => 25, 'preferred' => 15, 'rating' => 15, 'availability' => 15, 'load' => 5];

    /**
     * @param  array<string, mixed>  $stored
     * @return array<string, int>
     */
    public static function weights(array $stored): array
    {
        $w = self::DEFAULT_WEIGHTS;
        foreach (self::FACTORS as $f) {
            if (isset($stored[$f]) && is_numeric($stored[$f])) {
                $w[$f] = max(0, min(100, (int) $stored[$f]));
            }
        }

        return $w;
    }

    /**
     * @param  array<string, int>  $weights
     * @param  array<string, float|null>  $factors  name => 0..1, or null = not applicable
     * @return array{score: int, top: list<string>}
     */
    public static function score(array $weights, array $factors, int $maxReasons = 3): array
    {
        $sum = 0.0;
        $total = 0;
        $contributions = [];
        foreach (self::FACTORS as $name) {
            $value = $factors[$name] ?? null;
            $weight = $weights[$name] ?? 0;
            if ($value === null || $weight === 0) {
                continue;
            }
            $value = max(0.0, min(1.0, $value));
            $sum += $weight * $value;
            $total += $weight;
            if ($value >= 0.5) {
                $contributions[$name] = $weight * $value;
            }
        }
        arsort($contributions);

        return [
            'score' => $total === 0 ? 0 : (int) round($sum / $total * 100),
            'top' => array_slice(array_keys($contributions), 0, $maxReasons),
        ];
    }
}
