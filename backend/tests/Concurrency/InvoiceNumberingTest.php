<?php

use App\Core\Authorization\SyncRolesAndPermissions;
use App\Core\Tenancy\Tenancy;
use App\Modules\Pos\Models\Invoice;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use Tests\Support\PosFixture;

/*
| Gapless invoice numbers under concurrency (erd §8): 10 checkouts of 10 different orders, each in
| its own OS process and MySQL connection, released at the same instant, must get numbers 1…10
| exactly once — no duplicates and no gaps. Committed data; the database is reset afterwards.
*/

beforeEach(function () {
    Artisan::call('migrate:fresh');
    app(SyncRolesAndPermissions::class)();
});

afterEach(function () {
    Tenancy::clear();
    Artisan::call('migrate:fresh');
});

it('issues 1…10 exactly once when 10 checkouts race', function () {
    $f = PosFixture::make($this, 'race');
    $orders = collect(range(1, 10))->map(fn () => $f->haircutOrder());
    $goAt = sprintf('%.3f', microtime(true) + 3.0);
    $env = ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => config('database.connections.mysql.database'), 'QUEUE_CONNECTION' => 'sync', 'BROADCAST_CONNECTION' => 'null', 'CACHE_STORE' => 'array'];

    $results = Process::pool(function ($pool) use ($f, $orders, $env, $goAt) {
        foreach ($orders as $i => $order) {
            $pool->as("p{$i}")->env($env)->timeout(60)->command([PHP_BINARY, base_path('tests/Support/checkout_once.php'), (string) $f->b->salon->id, (string) $order->id, (string) $f->owner()->id, $goAt]);
        }
    })->start()->wait();

    $outcomes = collect($results)->map(function ($r) {
        expect($r->successful())->toBeTrue($r->errorOutput());

        return json_decode(trim($r->output()), true) ?? ['raw' => mb_substr($r->output().$r->errorOutput(), 0, 600)];
    });
    $year = now('Asia/Qatar')->year;

    expect($outcomes->where('ok', true))->toHaveCount(10)
        ->and($outcomes->pluck('number')->sort()->values()->all())->toBe(collect(range(1, 10))->map(fn ($n) => sprintf('INV-%d-%06d', $year, $n))->all())
        ->and($f->run(fn () => Invoice::query()->orderBy('sequence')->pluck('sequence')->all()))->toBe(range(1, 10));
});
