<?php

/*
| One POS checkout in its own OS process (invoice numbering under concurrency). Waits for a shared
| start instant, completes one order paid by card, prints one JSON line.
| argv: salonId orderId userId goAtUnixFloat
*/

use App\Core\Exceptions\AppException;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Pos\Actions\CompletePosOrder;
use App\Modules\Pos\Models\Invoice;
use App\Modules\Pos\Models\PosOrder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $salonId, $orderId, $userId, $goAt] = $argv;
$salon = Salon::query()->findOrFail((int) $salonId);

$result = Tenancy::runAs($salon, function () use ($orderId, $userId, $goAt) {
    $order = PosOrder::query()->findOrFail((int) $orderId);
    $user = User::query()->findOrFail((int) $userId);
    DB::connection()->getPdo();
    while (microtime(true) < (float) $goAt) {
        usleep(500);
    }
    try {
        $done = app(CompletePosOrder::class)($order, $user, [['method' => 'card', 'amount' => $order->total_amount]]);

        return ['ok' => true, 'number' => Invoice::query()->where('pos_order_id', $done->id)->value('number')];
    } catch (AppException $e) {
        return ['ok' => false, 'code' => $e->errorCode->value];
    }
});

echo json_encode($result).PHP_EOL;
