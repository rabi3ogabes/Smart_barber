<?php

use App\Core\Identity\Models\User;
use Tests\Support\BookingFixture as F;

/*
| The apps authorise private Reverb channels with their bearer token (Phase 8 live updates).
| The channel rules decide: a barber may listen to their own branch, never another salon's.
*/

beforeEach(function () {
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'test-key',
        'broadcasting.connections.reverb.secret' => 'test-secret',
        'broadcasting.connections.reverb.app_id' => 'test-app',
    ]);
    // Channel rules register on the default broadcaster at boot (null in tests): register them on reverb.
    require base_path('routes/channels.php');
});

it('signs the barber’s own branch channel and refuses another salon’s', function () {
    $a = F::make($this, 'salon-a');
    $b = F::make($this, 'salon-b');
    $barber = User::query()->findOrFail($a->barberA->user_id);
    $h = $this->staffHeaders($barber, $a->salon);

    $res = $this->postJson('/api/v1/staff/broadcasting/auth', ['socket_id' => '123.456', 'channel_name' => "private-salon.{$a->salon->public_id}.branch.{$a->branch->public_id}"], $h)->assertOk();
    expect($res->json('auth'))->toStartWith('test-key:');

    $this->postJson('/api/v1/staff/broadcasting/auth', ['socket_id' => '123.456', 'channel_name' => "private-salon.{$b->salon->public_id}.branch.{$b->branch->public_id}"], $h)->assertForbidden();
});

it('needs a token', function () {
    $this->postJson('/api/v1/staff/broadcasting/auth', ['socket_id' => '1.2', 'channel_name' => 'private-salon.x.branch.y'])->assertUnauthorized();
});

it('publishes the realtime settings in the app config', function () {
    $this->getJson('/api/v1/meta/app-config')->assertOk()->assertJsonPath('data.realtime.key', 'test-key');
});
