<?php

/*
| One loyalty/membership redemption in its own OS process (concurrency tests). Waits for a shared
| start instant, then redeems points (mode "points") or applies a membership (mode "membership")
| on one draft, and prints one JSON line.
| argv: mode salonId orderId userId goAtUnixFloat [points]
*/

use App\Core\Exceptions\AppException;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Loyalty\Actions\RedeemAtPos;
use App\Modules\Membership\Actions\ApplyMembership;
use App\Modules\Pos\Models\PosOrder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $mode, $salonId, $orderId, $userId, $goAt] = $argv;
$points = (int) ($argv[6] ?? 0);
$salon = Salon::query()->findOrFail((int) $salonId);

$result = Tenancy::runAs($salon, function () use ($mode, $orderId, $userId, $goAt, $points) {
    $order = PosOrder::query()->findOrFail((int) $orderId);
    $user = User::query()->findOrFail((int) $userId);
    DB::connection()->getPdo();
    while (microtime(true) < (float) $goAt) {
        usleep(500);
    }
    try {
        if ($mode === 'points') {
            app(RedeemAtPos::class)->points($order, $user, $points);

            return ['ok' => true, 'covered' => 1];
        }
        $r = app(ApplyMembership::class)($order, $user);

        return ['ok' => true, 'covered' => $r->covered, 'limited' => $r->limited?->value];
    } catch (AppException $e) {
        return ['ok' => false, 'code' => $e->errorCode->value];
    }
});

echo json_encode($result).PHP_EOL;
