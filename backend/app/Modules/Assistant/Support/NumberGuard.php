<?php

namespace App\Modules\Assistant\Support;

/**
 * Rule 10 for the assistant (ADR-017): every number in an answer must appear in a tool result
 * (or in the user's own question). Checked after the model writes and before anyone sees it.
 *
 * - Numbers are read in Western and Arabic-Indic digits, with "," or "٬" thousands and "." or
 *   "٫" decimals: "QAR 6,000.00", "٦٬٠٠٠", "12.5%".
 * - A number passes when a known value rounds to it at the precision it was written (6,000 for
 *   6000.00; 33.3 for 33.33; 33 for 33.3) — rounding is allowed, inventing is not.
 * - Known values are every number in the tool results, including those inside text (dates,
 *   "QAR 6,000.00"), plus minor-unit amounts read as major units.
 * - A timestamp in a tool result ("data_updated_at": "2026-12-07T10:35:12Z") gives only its
 *   date: its clock time and offset are metadata, and reading them would make whatever minute
 *   or second the data happened to be computed at a "known" number.
 */
final class NumberGuard
{
    /** An ISO-8601 date-time; group 1 is the date, the rest (time, fraction, offset) is dropped. */
    private const TIMESTAMP = '/(\d{4}-\d{2}-\d{2})[T ]\d{2}:\d{2}(?::\d{2}(?:\.\d+)?)?(?:Z|[+-]\d{2}:?\d{2})?/';

    /** @var list<float> */
    private array $known = [];

    /** @param list<mixed> $sources tool results, the question, the range … */
    public function __construct(array $sources)
    {
        foreach ($sources as $s) {
            $this->collect($s, null);
        }
        $this->known = array_values(array_unique($this->known, SORT_REGULAR));
    }

    /** @return list<string> numbers in $text that no source supports, as written */
    public function unsupported(string $text): array
    {
        $bad = [];
        foreach (self::numbers($text) as [$written, $value, $decimals]) {
            if (! $this->supports($value, $decimals)) {
                $bad[] = $written;
            }
        }

        return array_values(array_unique($bad));
    }

    public function supports(float $value, int $decimals): bool
    {
        foreach ($this->known as $k) {
            if (abs(round($k, $decimals) - $value) < 1e-9 || abs($k - $value) < 1e-9) {
                return true;
            }
        }

        return false;
    }

    /**
     * Every number written in a text: [as written, value, decimals].
     *
     * @return list<array{0: string, 1: float, 2: int}>
     */
    public static function numbers(string $text): array
    {
        $text = strtr($text, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٬' => ',', '٫' => '.']);
        preg_match_all('/\d{1,3}(?:,\d{3})+(?:\.\d+)?|\d+(?:\.\d+)?/u', $text, $m);
        $out = [];
        foreach ($m[0] as $written) {
            $plain = str_replace(',', '', $written);
            $dot = strpos($plain, '.');
            $out[] = [$written, (float) $plain, $dot === false ? 0 : strlen($plain) - $dot - 1];
        }

        return $out;
    }

    private function collect(mixed $value, ?string $key): void
    {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $this->collect($v, is_string($k) ? $k : $key);
            }

            return;
        }
        if (is_int($value) || is_float($value)) {
            $this->known[] = (float) $value;
            if ($key !== null && str_ends_with($key, '_amount')) {
                $this->known[] = $value / 100; // minor units → major
            }

            return;
        }
        if (is_string($value)) {
            $value = (string) preg_replace(self::TIMESTAMP, '$1', $value);
            foreach (self::numbers($value) as [, $n]) {
                $this->known[] = $n;
            }
        }
    }
}
