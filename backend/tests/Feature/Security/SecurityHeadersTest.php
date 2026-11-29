<?php

use App\Core\Identity\Models\PlatformAdmin;

/*
| Phase 15 audit (SEC-05): security headers on pages, API responses and errors.
*/
it('sends a strict CSP with a nonce on dashboard pages, and clickjacking / sniffing protection everywhere', function () {
    ['salon' => $salon, 'owner' => $owner] = $this->makeSalon();
    $this->enableTwoFactor($owner);

    $page = $this->actingAs($owner, 'web')->get($this->salonUrl($salon, '/'))->assertOk();
    $csp = (string) $page->headers->get('Content-Security-Policy');
    preg_match("/'nonce-([^']+)'/", $csp, $m);
    expect($csp)->toContain("default-src 'self'")->toContain("frame-ancestors 'none'")->toContain("object-src 'none'")->not->toContain("'unsafe-eval'")
        ->and($m[1] ?? '')->not->toBe('')
        ->and((string) $page->getContent())->toContain('nonce="'.$m[1].'"') // the inline theme script carries it
        ->and($page->headers->get('X-Frame-Options'))->toBe('DENY')
        ->and($page->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($page->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin');

    $api = $this->getJson('/api/v1/meta/app-config');
    expect($api->headers->get('Content-Security-Policy'))->toBe("default-src 'none'; frame-ancestors 'none'")
        ->and($api->headers->get('X-Content-Type-Options'))->toBe('nosniff');

    $login = $this->get($this->adminUrl('/login'))->assertOk();
    expect((string) $login->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'");

    $https = $this->get(str_replace('http://', 'https://', $this->salonUrl($salon, '/login')));
    expect($https->headers->get('Strict-Transport-Security'))->toBe('max-age=31536000; includeSubDomains');
});

it('serves Horizon on the console host to 2FA platform admins only', function () {
    $this->get('http://'.config('smartbarber.admin_subdomain').'.'.config('smartbarber.domain').'/horizon/api/stats')->assertForbidden();
    ['salon' => $salon, 'owner' => $owner] = $this->makeSalon();
    $this->enableTwoFactor($owner);
    $this->actingAs($owner, 'web')->get($this->adminUrl('/horizon/api/stats'))->assertForbidden(); // a salon owner is not a platform admin
    $this->get($this->salonUrl($salon, '/horizon'))->assertNotFound(); // not on salon hosts
    $admin = PlatformAdmin::factory()->create();
    $this->enableTwoFactor($admin);
    $this->actingAs($admin, 'platform')->get($this->adminUrl('/horizon/api/stats'))->assertOk();
});
