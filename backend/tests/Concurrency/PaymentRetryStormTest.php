<?php

use App\Core\Authorization\SyncRolesAndPermissions;
use App\Core\Tenancy\Tenancy;
use App\Modules\Payment\Models\Payment;
use App\Modules\Pos\Models\PosOrder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\PosFixture;

/*
| Phase 15 audit (REL-03): a flaky network makes the staff app retry "complete sale" — here 8 copies of
| the same request with the same Idempotency-Key, in 8 OS processes, released at the same instant,
| then a second wave after the first finished. Exactly one payment and one completion may result;
| every answer is the original success or 409 IDEMPOTENCY_IN_PROGRESS, and later retries replay it.
*/
beforeEach(function () {
    Artisan::call('migrate:fresh');
    app(SyncRolesAndPermissions::class)();
});

afterEach(function () {
    Tenancy::clear();
    Artisan::call('migrate:fresh');
});

it('takes one payment however many times the same checkout is retried at once', function () {
    $f = PosFixture::make($this, 'storm');
    $order = $f->haircutOrder();
    $token = str_replace('Bearer ', '', $this->staffHeaders($f->owner(), $f->b->salon)['Authorization']);
    $key = (string) Str::uuid();
    $body = (string) json_encode(['payments' => [['method' => 'card', 'amount' => (int) $order->total_amount]]]);
    $path = "/api/v1/staff/pos/orders/{$order->public_id}/complete";
    $env = ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => config('database.connections.mysql.database'), 'QUEUE_CONNECTION' => 'sync', 'BROADCAST_CONNECTION' => 'null', 'CACHE_STORE' => 'array'];

    $wave = function (int $n) use ($env, $path, $token, $key, $body) {
        $goAt = sprintf('%.3f', microtime(true) + 3.0);

        return collect(Process::pool(function ($pool) use ($n, $env, $path, $token, $key, $body, $goAt) {
            for ($i = 0; $i < $n; $i++) {
                $pool->as("p{$i}")->env($env)->timeout(60)->command([PHP_BINARY, base_path('tests/Support/complete_http_once.php'), $path, $token, $key, $body, $goAt]);
            }
        })->start()->wait())->map(fn ($r) => json_decode(trim($r->output()), true) ?? ['status' => 0, 'raw' => mb_substr($r->output().$r->errorOutput(), 0, 500)]);
    };

    $first = $wave(8);
    $ok = $first->where('status', 200);
    expect($first->every(fn ($r) => $r['status'] === 200 || ($r['status'] === 409 && ($r['body']['code'] ?? '') === 'IDEMPOTENCY_IN_PROGRESS')))->toBeTrue(json_encode($first->all()))
        ->and($ok->count())->toBeGreaterThanOrEqual(1)
        ->and($ok->pluck('body.data.id')->unique()->count())->toBe(1);

    $second = $wave(4);
    expect($second->pluck('status')->unique()->all())->toBe([200])
        ->and($second->pluck('body')->unique(fn ($b) => json_encode($b))->count())->toBe(1);

    $f->run(function () use ($order) {
        expect(Payment::query()->where('payable_id', $order->id)->where('status', 'succeeded')->count())->toBe(1)
            ->and(PosOrder::query()->findOrFail($order->id)->status->value ?? PosOrder::query()->findOrFail($order->id)->status)->toBe('completed');
    });
});
