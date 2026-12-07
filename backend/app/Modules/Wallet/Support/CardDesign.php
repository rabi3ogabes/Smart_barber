<?php

namespace App\Modules\Wallet\Support;

/**
 * A wallet card's look, stored as JSON on wallet_card_designs. normalize() is the single gate:
 * whatever the designer (or a crafted request) sends, only known keys and safe values come out —
 * colours are #RRGGBB, images are paths on the public disk under wallet/, text is plain and short.
 */
final class CardDesign
{
    public const LAYOUTS = ['rows_5', 'rows_4', 'two_rows', 'one_row'];

    public const FRAMES = ['circle', 'square', 'none'];

    public const EMPTY_STYLES = ['outline', 'faded', 'solid'];

    /** Ready-made looks for a men's grooming house. */
    public const PRESETS = [
        'noir_gold' => ['background' => '#0E0E10', 'text' => '#F4EFE6', 'accent' => '#C9A45C', 'stamp' => '#C9A45C', 'empty' => '#F4EFE6', 'icon' => 'scissors', 'frame' => 'circle', 'empty_style' => 'outline', 'layout' => 'rows_5'],
        'onyx' => ['background' => '#1B1C1F', 'text' => '#FFFFFF', 'accent' => '#9AA3AE', 'stamp' => '#FFFFFF', 'empty' => '#9AA3AE', 'icon' => 'razor', 'frame' => 'circle', 'empty_style' => 'faded', 'layout' => 'rows_5'],
        'tobacco' => ['background' => '#3A2A1E', 'text' => '#F3E7D3', 'accent' => '#D9A566', 'stamp' => '#D9A566', 'empty' => '#F3E7D3', 'icon' => 'mustache', 'frame' => 'circle', 'empty_style' => 'outline', 'layout' => 'rows_5'],
        'emerald' => ['background' => '#0F3B2E', 'text' => '#F1EBDD', 'accent' => '#D4B26A', 'stamp' => '#D4B26A', 'empty' => '#F1EBDD', 'icon' => 'crown', 'frame' => 'circle', 'empty_style' => 'outline', 'layout' => 'rows_5'],
        'royal' => ['background' => '#13213F', 'text' => '#F2F0EA', 'accent' => '#C8A86B', 'stamp' => '#C8A86B', 'empty' => '#F2F0EA', 'icon' => 'beard', 'frame' => 'square', 'empty_style' => 'outline', 'layout' => 'rows_5'],
        'ivory' => ['background' => '#F4EFE6', 'text' => '#151515', 'accent' => '#8C6A2F', 'stamp' => '#151515', 'empty' => '#151515', 'icon' => 'comb', 'frame' => 'circle', 'empty_style' => 'faded', 'layout' => 'rows_5'],
    ];

    /** @return array<string, mixed> */
    public static function defaults(): array
    {
        return self::PRESETS['noir_gold'] + [
            'preset' => 'noir_gold',
            'logo' => null,       // uploaded card logo; falls back to the salon logo, then the wordmark
            'wordmark' => null,   // text shown when there is no logo
            'label_stamps' => ['en' => 'STAMPS', 'ar' => 'الأختام'],
            'label_name' => ['en' => 'MEMBER', 'ar' => 'العضو'],
            'show_visits' => true,
            'show_reward' => true,
        ];
    }

    /**
     * @param  array<mixed>|null  $in
     * @return array<string, mixed>
     */
    public static function normalize(?array $in): array
    {
        $in ??= [];
        $d = self::defaults();
        $hex = fn (mixed $v, string $fallback): string => is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v) === 1 ? strtoupper($v) : $fallback;
        $pick = fn (mixed $v, array $allowed, string $fallback): string => is_string($v) && in_array($v, $allowed, true) ? $v : $fallback;
        $path = fn (mixed $v): ?string => is_string($v) && preg_match('#^wallet/[A-Za-z0-9/_\-]+\.(png|jpe?g|webp)$#', $v) === 1 ? $v : null;
        $text = function (mixed $v, array $fallback): array {
            $read = fn (string $l): string => mb_substr(trim(strip_tags(is_array($v) && is_scalar($v[$l] ?? null) ? (string) $v[$l] : '')), 0, 20);

            return ['en' => $read('en') !== '' ? $read('en') : $fallback['en'], 'ar' => $read('ar') !== '' ? $read('ar') : $fallback['ar']];
        };
        $wordmark = is_scalar($in['wordmark'] ?? null) ? mb_substr(trim(strip_tags((string) $in['wordmark'])), 0, 28) : '';

        return [
            'preset' => $pick($in['preset'] ?? null, [...array_keys(self::PRESETS), 'custom'], 'custom'),
            'layout' => $pick($in['layout'] ?? null, self::LAYOUTS, $d['layout']),
            'icon' => is_string($in['icon'] ?? null) && StampIcons::has($in['icon']) ? $in['icon'] : $d['icon'],
            'frame' => $pick($in['frame'] ?? null, self::FRAMES, $d['frame']),
            'empty_style' => $pick($in['empty_style'] ?? null, self::EMPTY_STYLES, $d['empty_style']),
            'background' => $hex($in['background'] ?? null, $d['background']),
            'text' => $hex($in['text'] ?? null, $d['text']),
            'accent' => $hex($in['accent'] ?? null, $d['accent']),
            'stamp' => $hex($in['stamp'] ?? null, $d['stamp']),
            'empty' => $hex($in['empty'] ?? null, $d['empty']),
            'logo' => $path($in['logo'] ?? null),
            'wordmark' => $wordmark !== '' ? $wordmark : null,
            'label_stamps' => $text($in['label_stamps'] ?? null, $d['label_stamps']),
            'label_name' => $text($in['label_name'] ?? null, $d['label_name']),
            'show_visits' => (bool) ($in['show_visits'] ?? $d['show_visits']),
            'show_reward' => (bool) ($in['show_reward'] ?? $d['show_reward']),
        ];
    }

    public static function perRow(string $layout, int $count): int
    {
        return max(1, match ($layout) {
            'one_row' => $count,
            'rows_5' => min(5, $count),
            'rows_4' => min(4, $count),
            default => (int) ceil($count / 2),
        });
    }

    /** @return list<list<int>> stamp numbers (1-based) per row */
    public static function rows(string $layout, int $count): array
    {
        return array_map('array_values', array_chunk(range(1, max(1, $count)), self::perRow($layout, $count)));
    }

    /** @return array{0: int, 1: int, 2: int} */
    public static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];
    }

    public static function isDark(string $hex): bool
    {
        [$r, $g, $b] = self::rgb($hex);

        return (0.2126 * $r + 0.7152 * $g + 0.0722 * $b) < 140;
    }
}
