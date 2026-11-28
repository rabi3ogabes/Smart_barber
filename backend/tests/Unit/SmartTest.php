<?php

use App\Modules\Smart\Support\IntervalPredictor;
use App\Modules\Smart\Support\MatchScorer;
use App\Modules\Smart\Support\RebookingSettings;

describe('interval prediction', function () {
    it('needs at least two visits on different days', function () {
        expect(IntervalPredictor::predict([]))->toBeNull()
            ->and(IntervalPredictor::predict(['2027-01-01']))->toBeNull()
            ->and(IntervalPredictor::predict(['2027-01-01', '2027-01-01']))->toBeNull();
    });

    it('uses the median gap and predicts from the last visit', function () {
        // gaps 21, 28, 35 → median 28
        expect(IntervalPredictor::predict(['2027-01-01', '2027-01-22', '2027-02-19', '2027-03-26']))
            ->toBe(['interval' => 28, 'visits' => 4, 'last' => '2027-03-26', 'next' => '2027-04-23']);
        // gaps 20, 40 → median 30 (an even count averages the middle two); gaps 20, 30, 20 → 20
        expect(IntervalPredictor::predict(['2027-03-02', '2027-01-01', '2027-01-21'])['interval'])->toBe(30)
            ->and(IntervalPredictor::predict(['2027-01-01', '2027-01-21', '2027-02-20', '2027-03-12'])['interval'])->toBe(20);
    });

    it('is not thrown by one unusual gap', function () {
        // a holiday gap of 90 days among 21-day visits
        $p = IntervalPredictor::predict(['2027-01-01', '2027-01-22', '2027-04-22', '2027-05-13', '2027-06-03']);
        expect($p['interval'])->toBe(21);
    });

    it('only looks at the last six visits', function () {
        $old = ['2025-01-01', '2025-03-01', '2025-06-01']; // long gaps, long ago
        $recent = ['2027-01-01', '2027-01-15', '2027-01-29', '2027-02-12', '2027-02-26', '2027-03-12'];
        expect(IntervalPredictor::predict([...$old, ...$recent]))->toMatchArray(['interval' => 14, 'visits' => 6]);
    });

    it('does not guess from gaps shorter than a week or longer than four months', function () {
        expect(IntervalPredictor::predict(['2027-01-01', '2027-01-03', '2027-01-05']))->toBeNull()
            ->and(IntervalPredictor::predict(['2026-01-01', '2026-06-01']))->toBeNull();
    });
});

describe('quiet hours', function () {
    it('handles windows that wrap past midnight', function () {
        expect(RebookingSettings::isQuiet('22:30', '21:00', '10:00'))->toBeTrue()
            ->and(RebookingSettings::isQuiet('09:59', '21:00', '10:00'))->toBeTrue()
            ->and(RebookingSettings::isQuiet('10:00', '21:00', '10:00'))->toBeFalse()
            ->and(RebookingSettings::isQuiet('13:00', '12:00', '14:00'))->toBeTrue()
            ->and(RebookingSettings::isQuiet('15:00', '12:00', '14:00'))->toBeFalse()
            ->and(RebookingSettings::isQuiet('03:00', '00:00', '00:00'))->toBeFalse();
    });
});

describe('match scoring', function () {
    $w = MatchScorer::DEFAULT_WEIGHTS;

    it('defaults to weights that add up to 100', function () use ($w) {
        expect(array_sum($w))->toBe(100)->and(array_keys($w))->toBe(MatchScorer::FACTORS);
    });

    it('is the weighted average of the factors that apply, 0–100', function () use ($w) {
        $all = array_fill_keys(MatchScorer::FACTORS, 1.0);
        expect(MatchScorer::score($w, $all)['score'])->toBe(100)
            ->and(MatchScorer::score($w, array_fill_keys(MatchScorer::FACTORS, 0.0))['score'])->toBe(0);
        // specialty 25×1 + history 25×0.5 + preferred 15×0 + rating 15×1 + availability 15×1 + load 5×0 = 67.5 → 68
        $f = ['specialty' => 1.0, 'history' => 0.5, 'preferred' => 0.0, 'rating' => 1.0, 'availability' => 1.0, 'load' => 0.0];
        expect(MatchScorer::score($w, $f)['score'])->toBe(68);
    });

    it('leaves out factors that don’t apply instead of counting them as zero', function () use ($w) {
        // a new customer: no history, no preferred barber → specialty 25 + rating 15 + availability 15 + load 5 = 60
        $f = ['specialty' => 1.0, 'history' => null, 'preferred' => null, 'rating' => 0.5, 'availability' => 1.0, 'load' => 1.0];
        // (25 + 7.5 + 15 + 5) / 60 = 87.5 → 88
        expect(MatchScorer::score($w, $f)['score'])->toBe(88);
    });

    it('follows the salon’s weights, and a weight of 0 switches a factor off', function () use ($w) {
        $f = ['specialty' => 0.0, 'history' => 1.0, 'preferred' => null, 'rating' => null, 'availability' => null, 'load' => null];
        expect(MatchScorer::score($w, $f)['score'])->toBe(50); // 25 / 50
        $weights = MatchScorer::weights(['specialty' => 0, 'history' => 40, 'unknown' => 99, 'rating' => 'x']);
        expect($weights)->toMatchArray(['specialty' => 0, 'history' => 40, 'rating' => 15])->not->toHaveKey('unknown')
            ->and(MatchScorer::score($weights, $f)['score'])->toBe(100);
        expect(MatchScorer::weights(['load' => 500])['load'])->toBe(100)->and(MatchScorer::weights(['load' => -3])['load'])->toBe(0);
    });

    it('gives as reasons only true facts, the biggest contributions first', function () use ($w) {
        $f = ['specialty' => 1.0, 'history' => 0.25, 'preferred' => 1.0, 'rating' => 0.6, 'availability' => 0.9, 'load' => 1.0];
        // contributions ≥ 0.5: specialty 25, preferred 15, availability 13.5, rating 9, load 5 (history 0.25 is not a reason)
        expect(MatchScorer::score($w, $f)['top'])->toBe(['specialty', 'preferred', 'availability']);
        expect(MatchScorer::score($w, $f, 5)['top'])->toBe(['specialty', 'preferred', 'availability', 'rating', 'load']);
    });
});
