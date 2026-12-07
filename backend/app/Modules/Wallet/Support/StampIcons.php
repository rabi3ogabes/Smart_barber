<?php

namespace App\Modules\Wallet\Support;

/**
 * The stamp icon library for men's grooming: line icons on a 64×64 grid drawn with currentColor,
 * so one icon serves the filled stamp and the empty one. The same shapes are rendered to PNG masks
 * (resources/wallet/stamps/{key}.png, black on transparent) for the wallet images.
 */
final class StampIcons
{
    private const S = 'fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"';

    /** @return array<string, array{en: string, ar: string, svg: string}> */
    public static function all(): array
    {
        $s = self::S;

        return [
            'scissors' => ['en' => 'Scissors', 'ar' => 'مقص', 'svg' => "<g $s><circle cx=\"18\" cy=\"47\" r=\"7.5\"/><circle cx=\"46\" cy=\"47\" r=\"7.5\"/><path d=\"M23.5 41.5L45 8M40.5 41.5L19 8\"/></g><circle cx=\"32\" cy=\"25\" r=\"2\" fill=\"currentColor\"/>"],
            'razor' => ['en' => 'Straight razor', 'ar' => 'موس حلاقة', 'svg' => "<g $s><path d=\"M8 40l26-26c3-3 8-3 11 0l1 1-30 30z\"/><path d=\"M16 45l-4 4c-2 2-2 5 0 7s5 2 7 0l14-14\"/><path d=\"M38 20l4 4\"/></g>"],
            'comb' => ['en' => 'Comb', 'ar' => 'مشط', 'svg' => "<g $s><rect x=\"8\" y=\"20\" width=\"48\" height=\"10\" rx=\"3\"/><path d=\"M12 30v16M17 30v16M22 30v16M27 30v16M32 30v16M37 30v16M42 30v12M47 30v12M52 30v12\"/></g>"],
            'mustache' => ['en' => 'Moustache', 'ar' => 'شارب', 'svg' => '<path d="M32 30c-3-5-9-7-14-5-4 1.5-6 5-9 6 1 6 6 10 12 9 5-.8 8-4 11-7 3 3 6 6.2 11 7 6 1 11-3 12-9-3-1-5-4.5-9-6-5-2-11 0-14 5z" fill="currentColor"/>'],
            'beard' => ['en' => 'Beard', 'ar' => 'لحية', 'svg' => "<g $s><path d=\"M12 18v10c0 15 9 26 20 26s20-11 20-26V18\"/><path d=\"M22 34c3-3 7-4 10-2 3-2 7-1 10 2\"/><path d=\"M26 42c4 2 8 2 12 0\"/></g>"],
            'clipper' => ['en' => 'Clipper', 'ar' => 'ماكينة', 'svg' => "<g $s><path d=\"M22 18h20l-2 36a4 4 0 0 1-4 4h-8a4 4 0 0 1-4-4z\"/><path d=\"M20 10h24v8H20z\"/><path d=\"M24 10V6M29 10V6M34 10V6M39 10V6\"/><circle cx=\"32\" cy=\"34\" r=\"4\"/></g>"],
            'pole' => ['en' => 'Barber pole', 'ar' => 'عمود الحلاق', 'svg' => "<g $s><rect x=\"22\" y=\"14\" width=\"20\" height=\"36\" rx=\"4\"/><path d=\"M18 10h28M18 54h28\"/><path d=\"M22 24l20-8M22 36l20-8M22 48l20-8\"/></g>"],
            'crown' => ['en' => 'Crown', 'ar' => 'تاج', 'svg' => "<g $s><path d=\"M10 46L8 19l13 11 11-18 11 18 13-11-2 27z\"/><path d=\"M10 53h44\"/></g><g fill=\"currentColor\"><circle cx=\"8\" cy=\"17\" r=\"2.6\"/><circle cx=\"32\" cy=\"10\" r=\"2.6\"/><circle cx=\"56\" cy=\"17\" r=\"2.6\"/></g>"],
            'star' => ['en' => 'Star', 'ar' => 'نجمة', 'svg' => "<path d=\"M32 7.5l7.4 15.3 16.6 2.3-12.1 11.6 3 16.6L32 45.4l-14.9 7.9 3-16.6L8 25.1l16.6-2.3z\" $s/>"],
            'diamond' => ['en' => 'Diamond', 'ar' => 'ألماسة', 'svg' => "<g $s><path d=\"M18 13h28l11 13-25 32L7 26z\"/><path d=\"M7 26h50\"/><path d=\"M24.5 13L20 26l12 32 12-32-4.5-13\"/></g>"],
        ];
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, self::all());
    }

    public static function svg(string $key, string $class = ''): string
    {
        $icon = self::all()[$key] ?? self::all()['scissors'];

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" aria-hidden="true"'.($class !== '' ? ' class="'.e($class).'"' : '').'>'.$icon['svg'].'</svg>';
    }

    public static function maskPath(string $key): string
    {
        return resource_path('wallet/stamps/'.(self::has($key) ? $key : 'scissors').'.png');
    }

    /** @return list<array{key: string, label: array{en: string, ar: string}, svg: string}> for the designer */
    public static function catalog(): array
    {
        $out = [];
        foreach (self::all() as $key => $icon) {
            $out[] = ['key' => $key, 'label' => ['en' => $icon['en'], 'ar' => $icon['ar']], 'svg' => self::svg($key)];
        }

        return $out;
    }
}
