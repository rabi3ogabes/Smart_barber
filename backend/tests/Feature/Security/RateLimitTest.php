<?php

/*
| Phase 15 audit: rate limits (REL-01, SEC-06).
*/
it('limits signed-out API traffic per IP, never in one shared bucket', function () {
    for ($i = 0; $i < 120; $i++) {
        $this->getJson('/api/v1/meta/app-config', ['REMOTE_ADDR' => '10.0.0.1'])->assertOk();
    }
    $this->getJson('/api/v1/meta/app-config')->assertOk(); // another visitor is unaffected
    $this->call('GET', '/api/v1/meta/app-config', [], [], [], ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_ACCEPT' => 'application/json'])->assertStatus(429);
});

it('slows password guessing on one account even from many IPs', function () {
    ['salon' => $salon, 'owner' => $owner] = $this->makeSalon();
    $url = $this->salonUrl($salon, '/login');
    for ($i = 1; $i <= 5; $i++) {
        $this->call('POST', $url, ['email' => $owner->email, 'password' => 'wrong'], [], [], ['REMOTE_ADDR' => "10.0.1.{$i}"]);
    }
    $this->call('POST', $url, ['email' => $owner->email, 'password' => 'wrong'], [], [], ['REMOTE_ADDR' => '10.0.1.99'])->assertStatus(429);
});
