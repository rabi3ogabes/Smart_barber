<?php

namespace App\Modules\Notification\Support;

use App\Modules\Notification\Models\NotificationTemplate;

/**
 * Turns an event into words for one channel and language: the salon's own template when it has
 * one, else the platform default (lang/{ar,en}/notifications.php). Variables are written as
 * {{name}}. In Arabic every inserted value is wrapped in Unicode first-strong isolates
 * (U+2068 … U+2069), so times, prices, phone numbers and Latin names keep their own direction
 * inside right-to-left text instead of scrambling it.
 */
final class TemplateRenderer
{
    public const FSI = "\u{2068}";

    public const PDI = "\u{2069}";

    /**
     * @param  array<string, mixed>  $variables
     * @return array{title: string, body: string, whatsapp_template: string|null, custom: bool}
     */
    public static function render(string $event, string $channel, string $locale, array $variables): array
    {
        $own = NotificationTemplate::query()->where('event_key', $event)->where('channel', $channel)->where('locale', $locale)->where('is_active', true)->first();
        $title = $own->subject ?? (string) __("notifications.{$event}.title", [], $locale);
        $body = $own->body ?? (string) __("notifications.{$event}.body", [], $locale);

        return [
            'title' => self::fill($title, $variables, $locale),
            'body' => self::fill($body, $variables, $locale),
            'whatsapp_template' => $own?->whatsapp_template,
            'custom' => $own !== null,
        ];
    }

    /**
     * @param  array<string, mixed>  $variables
     */
    public static function fill(string $text, array $variables, string $locale): string
    {
        // A template that is just one variable (e.g. a campaign's own words) is inserted as is.
        $whole = preg_match('/^\s*\{\{\s*[a-z0-9_]+\s*\}\}\s*$/i', $text) === 1;

        return (string) preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', function (array $m) use ($variables, $locale, $whole) {
            $value = $variables[$m[1]] ?? '';
            $value = is_array($value) ? (string) ($value[$locale] ?? $value['en'] ?? reset($value) ?: '') : (string) $value;

            return $locale === 'ar' && $value !== '' && ! $whole ? self::FSI.$value.self::PDI : $value;
        }, $text);
    }
}
