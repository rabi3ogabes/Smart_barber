<?php

namespace App\Modules\Analytics\Support;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * An inclusive range of local dates (Y-m-d), at most a year long, with the period just before it
 * (the same number of days) for comparisons.
 */
final class DateRange
{
    public const MAX_DAYS = 366;

    public const PRESETS = ['today', '7d', '30d', 'month', 'year'];

    private function __construct(public readonly string $from, public readonly string $to) {}

    public static function of(string $from, string $to): self
    {
        $f = CarbonImmutable::createFromFormat('!Y-m-d', $from);
        $t = CarbonImmutable::createFromFormat('!Y-m-d', $to);
        if ($f === null || $t === null || $f->format('Y-m-d') !== $from || $t->format('Y-m-d') !== $to) {
            throw new InvalidArgumentException('Dates must be Y-m-d.');
        }
        if ($t->lessThan($f)) {
            [$f, $t] = [$t, $f];
        }
        if ($f->diffInDays($t) + 1 > self::MAX_DAYS) {
            $f = $t->subDays(self::MAX_DAYS - 1);
        }

        return new self($f->format('Y-m-d'), $t->format('Y-m-d'));
    }

    /** today, 7d (last 7 days incl. today), 30d, month (to date), year (to date). */
    public static function preset(string $preset, string $timezone, ?CarbonImmutable $now = null): self
    {
        $today = ($now ?? CarbonImmutable::now())->setTimezone($timezone)->startOfDay();

        return match ($preset) {
            'today' => self::of($today->format('Y-m-d'), $today->format('Y-m-d')),
            '7d' => self::of($today->subDays(6)->format('Y-m-d'), $today->format('Y-m-d')),
            '30d' => self::of($today->subDays(29)->format('Y-m-d'), $today->format('Y-m-d')),
            'month' => self::of($today->startOfMonth()->format('Y-m-d'), $today->format('Y-m-d')),
            'year' => self::of($today->startOfYear()->format('Y-m-d'), $today->format('Y-m-d')),
            default => throw new InvalidArgumentException("Unknown preset {$preset}."),
        };
    }

    public function days(): int
    {
        return (int) CarbonImmutable::parse($this->from)->diffInDays(CarbonImmutable::parse($this->to)) + 1;
    }

    public function previous(): self
    {
        $f = CarbonImmutable::parse($this->from);

        return self::of($f->subDays($this->days())->format('Y-m-d'), $f->subDay()->format('Y-m-d'));
    }

    /** @return list<string> */
    public function dates(): array
    {
        $out = [];
        for ($d = CarbonImmutable::parse($this->from); $d->format('Y-m-d') <= $this->to; $d = $d->addDay()) {
            $out[] = $d->format('Y-m-d');
        }

        return $out;
    }

    /** @return array{from: string, to: string} */
    public function toArray(): array
    {
        return ['from' => $this->from, 'to' => $this->to];
    }
}
