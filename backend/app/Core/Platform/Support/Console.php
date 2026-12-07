<?php

namespace App\Core\Platform\Support;

use Illuminate\Http\Request;

/**
 * Where the Super Admin console is served (ADR-022).
 *
 * - Host mode (default): its own host, `{admin_subdomain}.{domain}`.
 * - Path mode: under `/{path}` on the app's own host (APP_URL). It is used when APP_ADMIN_PATH is
 *   set, or automatically when APP_URL is a subdomain of the root domain other than the
 *   console's host, as on a demo served at barbers.example.com: then the console is at
 *   barbers.example.com/admin and needs no DNS record of its own.
 */
final class Console
{
    public const DEFAULT_PATH = 'admin';

    public static function path(): ?string
    {
        $explicit = trim((string) config('smartbarber.admin_path'), '/');
        if ($explicit !== '') {
            return $explicit;
        }
        $host = self::appHost();

        return $host !== null && $host !== self::adminHost() && str_ends_with($host, '.'.config('smartbarber.domain')) ? self::DEFAULT_PATH : null;
    }

    /** The host the console routes are bound to. */
    public static function host(): string
    {
        return self::path() !== null ? (self::appHost() ?? self::adminHost()) : self::adminHost();
    }

    /** '' in host mode, '/admin' in path mode. */
    public static function base(): string
    {
        $path = self::path();

        return $path === null ? '' : '/'.$path;
    }

    /** A console path, e.g. url('/login') → '/admin/login'; url('/') → '/admin'. */
    public static function url(string $path = '/'): string
    {
        $base = self::base();
        $path = '/'.ltrim($path, '/');

        return $base !== '' && $path === '/' ? $base : $base.$path;
    }

    public static function absoluteUrl(string $path = '/'): string
    {
        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';

        return $scheme.'://'.self::host().self::url($path);
    }

    public static function isRequest(Request $request): bool
    {
        if ($request->getHost() !== self::host()) {
            return false;
        }
        $path = self::path();

        return $path === null || $request->is($path) || $request->is($path.'/*');
    }

    private static function adminHost(): string
    {
        return config('smartbarber.admin_subdomain').'.'.config('smartbarber.domain');
    }

    private static function appHost(): ?string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        return is_string($host) && $host !== '' ? $host : null;
    }
}
