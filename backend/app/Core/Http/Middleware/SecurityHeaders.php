<?php

namespace App\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers on every response (Phase 15 audit, SEC-05).
 *
 * Pages get a strict Content-Security-Policy: scripts only from this origin plus a per-request nonce
 * (the one inline script, the theme bootstrap, carries it; Vite tags get it through
 * Vite::useCspNonce()); no framing (clickjacking); connections only to this origin, Reverb and the
 * media CDN. Styles allow 'unsafe-inline' because Vue writes style attributes. API responses get
 * `default-src 'none'`. HSTS is sent on HTTPS only.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        $h = $response->headers;
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'DENY');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(), payment=(), usb=()');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin');
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        if ($h->has('Content-Security-Policy')) {
            return $response; // e.g. files served by the framework set their own sandboxed policy
        }
        $type = (string) $h->get('Content-Type');
        $h->set('Content-Security-Policy', str_contains($type, 'text/html') ? self::pagePolicy($nonce) : "default-src 'none'; frame-ancestors 'none'");

        return $response;
    }

    public static function pagePolicy(string $nonce): string
    {
        $connect = ["'self'"];
        $reverb = (array) config('reverb.apps.apps.0.options', []);
        if ((string) ($reverb['host'] ?? '') !== '') {
            $scheme = ($reverb['scheme'] ?? 'https') === 'https' ? 'wss' : 'ws';
            $connect[] = "{$scheme}://{$reverb['host']}".(isset($reverb['port']) ? ":{$reverb['port']}" : '');
        }
        $media = array_filter([(string) config('filesystems.disks.s3.url'), (string) config('smartbarber.media_cdn_url')]);
        $scripts = ["'self'", "'nonce-{$nonce}'"];
        if (is_file(public_path('hot'))) { // Vite dev server (local only)
            $hot = trim((string) file_get_contents(public_path('hot')));
            $scripts[] = $hot;
            $connect[] = $hot;
            $connect[] = preg_replace('#^http#', 'ws', $hot);
        }

        return implode('; ', [
            "default-src 'self'",
            'script-src '.implode(' ', $scripts),
            "style-src 'self' 'unsafe-inline'".(isset($hot) ? " {$hot}" : ''),
            "img-src 'self' data: blob: ".implode(' ', $media),
            "font-src 'self' data:",
            'connect-src '.implode(' ', $connect),
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ]);
    }
}
