<?php

namespace App\Modules\Smart\Support;

use App\Core\Settings\Settings;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Booking\Availability\AvailabilityService;
use App\Modules\Booking\Availability\EligibleBarbers;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Support\Selection;
use App\Modules\Catalog\Models\Service;
use App\Modules\Customer\Models\Customer;
use App\Modules\HairHistory\Models\HaircutStyle;
use App\Modules\HairHistory\Models\HairHistory;
use App\Modules\Staff\Models\Barber;
use Carbon\CarbonImmutable;

/**
 * Ranks the barbers who can do the chosen services for this customer (ADR-015). Every number
 * comes from the database; reasons are short facts in AR and EN ("Specialises in fades",
 * "You've visited 4 times", "Free at 19:30"). Factors:
 *
 *  - specialty: the services' specialties (and the customer's last style) the barber lists;
 *  - history: the customer's completed visits with the barber (4+ = full marks);
 *  - preferred: the customer's preferred barber;
 *  - rating: published reviews (3+ needed; otherwise neutral);
 *  - availability: free in the requested window; the earliest free barber scores 1, later ones less;
 *  - load: a lighter day (the requested one) than the others.
 */
final class MatchingService
{
    /** Words in a service's English name that reveal its specialty when none is set. */
    private const KEYWORDS = [
        'fade' => 'fade', 'beard' => 'beard', 'shave' => 'shave', 'kid' => 'kids', 'child' => 'kids',
        'colour' => 'coloring', 'color' => 'coloring', 'dye' => 'coloring', 'facial' => 'facial', 'styl' => 'styling',
    ];

    public function __construct(private readonly AvailabilityService $availability) {}

    /**
     * @param  list<Service>  $services
     * @return list<array{barber: Barber, score: int, reasons: array{en: list<string>, ar: list<string>}, factors: array<string, float|null>, next_free: string|null}>
     */
    public function rank(Branch $branch, array $services, ?Customer $customer, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $salon = Salon::query()->findOrFail($branch->salon_id);
        $weights = MatchScorer::weights((array) Settings::get($salon, 'smart.matching.weights', []));
        $serviceIds = array_map(fn (Service $s) => $s->id, $services);
        $barbers = EligibleBarbers::for($branch, $serviceIds);
        if ($barbers->isEmpty()) {
            return [];
        }

        $wanted = $this->wantedSpecialties($services, $customer);
        $visits = $customer === null ? collect() : Booking::query()->where('customer_id', $customer->id)->where('status', BookingStatus::Completed)
            ->selectRaw('barber_id, count(*) as n')->groupBy('barber_id')->pluck('n', 'barber_id');
        $dayStart = $from->setTimezone($branch->timezone)->startOfDay()->utc(); // the requested day's bookings
        $load = Booking::query()->whereIn('barber_id', $barbers->pluck('id'))->whereIn('status', BookingStatus::ACTIVE)
            ->where('starts_at', '>=', $dayStart)->where('starts_at', '<', $dayStart->addDay())
            ->get(['barber_id', 'starts_at', 'ends_at'])->groupBy('barber_id')
            ->map(fn ($rows) => $rows->sum(fn (Booking $b) => $b->starts_at->diffInMinutes($b->ends_at)));
        $maxLoad = (float) max(1, (int) $load->max());

        $nextFree = [];
        foreach ($barbers as $barber) {
            $nextFree[$barber->id] = $this->firstFree($branch, new Selection($services), $barber, $from, $to);
        }
        // Sooner is better, measured from the earliest time anyone is free (that barber gets 1).
        $earliest = collect($nextFree)->filter()->min() ?? $from;
        $span = max(1, $earliest->diffInMinutes($to));

        $out = [];
        foreach ($barbers as $barber) {
            $next = $nextFree[$barber->id];
            $n = (int) ($visits[$barber->id] ?? 0);
            $specialties = $barber->specialties ?? [];
            $matched = array_values(array_intersect($wanted, $specialties));
            $factors = [
                'specialty' => $wanted === [] ? null : count($matched) / count($wanted),
                'history' => $customer === null ? null : min($n, 4) / 4,
                'preferred' => $customer?->preferred_barber_id === null ? null : ($customer->preferred_barber_id === $barber->id ? 1.0 : 0.0),
                'rating' => $barber->rating_count >= 3 && $barber->rating_avg !== null ? ((float) $barber->rating_avg - 1) / 4 : 0.5,
                'availability' => $next === null ? 0.0 : 1 - 0.5 * ($earliest->diffInMinutes($next) / $span),
                'load' => $barbers->count() < 2 ? null : 1 - ((float) ($load[$barber->id] ?? 0)) / $maxLoad,
            ];
            $result = MatchScorer::score($weights, $factors);
            $out[] = [
                'barber' => $barber,
                'score' => $result['score'],
                'reasons' => $this->reasons($result['top'], $branch, $barber, $matched, $n, $next),
                'factors' => $factors,
                'next_free' => $next?->toIso8601ZuluString(),
            ];
        }
        usort($out, fn ($a, $b) => [$b['score'], $a['barber']->sort_order] <=> [$a['score'], $b['barber']->sort_order]);

        return $out;
    }

    /**
     * @param  list<Service>  $services
     * @return list<string>
     */
    private function wantedSpecialties(array $services, ?Customer $customer): array
    {
        $wanted = [];
        foreach ($services as $s) {
            $specialty = $s->specialty;
            if ($specialty === null) {
                $name = strtolower((string) $s->getTranslation('name', 'en'));
                foreach (self::KEYWORDS as $word => $value) {
                    if (str_contains($name, $word)) {
                        $specialty = $value;
                        break;
                    }
                }
            }
            if ($specialty !== null) {
                $wanted[] = $specialty;
            }
        }
        if ($customer !== null) {
            $last = HairHistory::query()->with('hairStyle')->where('customer_id', $customer->id)->latest('id')->first();
            $category = $last?->hairStyle?->category;
            if ($category !== null && isset(HaircutStyle::CATEGORY_SPECIALTY[$category])) {
                $wanted[] = HaircutStyle::CATEGORY_SPECIALTY[$category];
            }
        }

        return array_values(array_unique($wanted));
    }

    private function firstFree(Branch $branch, Selection $selection, Barber $barber, CarbonImmutable $from, CarbonImmutable $to): ?CarbonImmutable
    {
        $day = $from->setTimezone($branch->timezone)->startOfDay();
        $last = $to->setTimezone($branch->timezone)->toDateString();
        for ($d = $day; $d->toDateString() <= $last; $d = $d->addDay()) {
            foreach ($this->availability->slots($branch, $selection, $barber, $d->toDateString(), true) as $slot) {
                $start = CarbonImmutable::parse($slot['starts_at']);
                if ($start->greaterThanOrEqualTo($from) && $start->lessThan($to)) {
                    return $start;
                }
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $top
     * @param  list<string>  $matched
     * @return array{en: list<string>, ar: list<string>}
     */
    private function reasons(array $top, Branch $branch, Barber $barber, array $matched, int $visits, ?CarbonImmutable $next): array
    {
        $out = ['en' => [], 'ar' => []];
        foreach (['en', 'ar'] as $lang) {
            foreach ($top as $factor) {
                $out[$lang][] = match ($factor) {
                    'specialty' => __('ui.match.specialty', ['specialty' => __('ui.specialties.'.$matched[0], [], $lang)], $lang),
                    'history' => trans_choice('ui.match.history', $visits, ['count' => $visits], $lang),
                    'preferred' => __('ui.match.preferred', [], $lang),
                    'rating' => __('ui.match.rating', ['rating' => number_format((float) $barber->rating_avg, 1), 'count' => $barber->rating_count], $lang),
                    'availability' => $next === null ? '' : $this->freeAt($branch, $next, $lang),
                    'load' => __('ui.match.load', [], $lang),
                    default => '',
                };
            }
            $out[$lang] = array_values(array_filter($out[$lang]));
        }

        return $out;
    }

    private function freeAt(Branch $branch, CarbonImmutable $at, string $lang): string
    {
        $local = $at->setTimezone($branch->timezone);
        $today = CarbonImmutable::now($branch->timezone);
        $time = $local->format('H:i');
        if ($local->isSameDay($today)) {
            return __('ui.match.free_today', ['time' => $time], $lang);
        }

        return __('ui.match.free_on', ['day' => $local->locale($lang)->translatedFormat('l'), 'time' => $time], $lang);
    }
}
