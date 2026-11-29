<?php

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Tenancy\Models\Branch;
use App\Modules\Inventory\Actions\PurchaseOrders;
use App\Modules\Inventory\Actions\StockOperations;
use App\Modules\Inventory\Actions\Stocktakes;
use App\Modules\Inventory\Models\BranchStock;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\PurchaseOrder;
use App\Modules\Inventory\Models\Supplier;
use App\Modules\Notification\Models\InAppNotification;
use App\Modules\Pos\Actions\CompletePosOrder;
use App\Modules\Pos\Actions\RefundOrderItems;
use App\Modules\Pos\Enums\ItemType;
use Illuminate\Support\Facades\DB;
use Tests\Support\PosFixture;

function invCode(callable $fn): ?ErrorCode
{
    try {
        $fn();
    } catch (AppException $e) {
        return $e->errorCode;
    }

    return null;
}

/** On hand per the cache, and per the ledger — they must always agree. */
function invStock(PosFixture $f, Product $p, ?int $branchId = null): array
{
    $branchId ??= $f->b->branch->id;

    return $f->run(fn () => [
        (int) BranchStock::query()->where('branch_id', $branchId)->where('product_id', $p->id)->value('on_hand'),
        (int) InventoryMovement::query()->where('branch_id', $branchId)->where('product_id', $p->id)->sum('quantity'),
    ]);
}

function invSecondBranch(PosFixture $f): Branch
{
    return $f->run(fn () => Branch::query()->create(['name' => ['ar' => 'لوسيل', 'en' => 'Lusail'], 'timezone' => 'Asia/Qatar']));
}

function invReceive(PosFixture $f, Product $p, int $qty, int $cost = 2000): PurchaseOrder
{
    return $f->run(function () use ($f, $p, $qty, $cost) {
        $po = app(PurchaseOrders::class)->saveDraft(null, $f->b->branch, Supplier::query()->create(['name' => 'Gulf Supplies']), [['product' => $p, 'quantity' => $qty, 'unit_cost' => $cost]], $f->owner());
        app(PurchaseOrders::class)->markOrdered($po);

        return app(PurchaseOrders::class)->receive($po, [$po->items()->sole()->id => $qty], $f->owner());
    });
}

it('keeps stock equal to the sum of an append-only ledger through every kind of movement', function () {
    $f = PosFixture::make($this);
    $ops = app(StockOperations::class);
    invReceive($f, $f->wax, 10);
    $f->run(fn () => $ops->adjust($f->b->branch, $f->wax, -2, 'damaged', $f->owner()));
    $f->run(fn () => $ops->useInService($f->b->branch, $f->wax, 1, $f->owner()));

    // A sale at the till moves stock inside the checkout; a refund brings the unit back.
    $f->openShift(0);
    $sale = $f->order([[ItemType::Product, $f->wax->public_id, 3]]);
    $f->run(fn () => app(CompletePosOrder::class)($sale, $f->owner(), [['method' => 'cash', 'amount' => 13500]]));
    $line = $f->run(fn () => $sale->items()->sole());
    $f->run(fn () => app(RefundOrderItems::class)($sale, $f->owner(), [['item' => $line, 'quantity' => 1]], 'cash', 'unopened'));

    expect(invStock($f, $f->wax))->toBe([5, 5]) // 10 − 2 − 1 − 3 + 1
        ->and($f->run(fn () => InventoryMovement::query()->orderBy('id')->pluck('type')->all()))->toBe(['purchase', 'adjustment', 'service_use', 'sale', 'return'])
        ->and($f->run(fn () => InventoryMovement::query()->where('type', 'sale')->sole()->only(['quantity', 'source_type', 'source_id'])))
        ->toBe(['quantity' => -3, 'source_type' => 'pos_order_item', 'source_id' => $line->id]);

    // Corrections are new rows; the ledger itself can't be edited or deleted.
    $m = $f->run(fn () => InventoryMovement::query()->first());
    expect(fn () => $f->run(fn () => $m->forceFill(['quantity' => 99])->save()))->toThrow(LogicException::class)
        ->and(fn () => $f->run(fn () => $m->delete()))->toThrow(LogicException::class);

    // Only sales and use in service may go below zero.
    expect(invCode(fn () => $f->run(fn () => $ops->adjust($f->b->branch, $f->wax, -6, 'lost', $f->owner()))))->toBe(ErrorCode::StockInsufficient)
        ->and(invStock($f, $f->wax))->toBe([5, 5]);
});

it('moves stock between branches atomically: both sides or neither', function () {
    $f = PosFixture::make($this);
    $lusail = invSecondBranch($f);
    invReceive($f, $f->wax, 4);
    $ops = app(StockOperations::class);

    [$out, $in] = $f->run(fn () => $ops->transfer($f->b->branch, $lusail, $f->wax, 3, $f->owner(), 'weekend demand'));
    expect([$out->quantity, $in->quantity])->toBe([-3, 3])->and($out->transfer_group)->toBe($in->transfer_group)
        ->and(invStock($f, $f->wax))->toBe([1, 1])->and(invStock($f, $f->wax, $lusail->id))->toBe([3, 3]);

    // Not enough at the sending branch: nothing moves anywhere.
    expect(invCode(fn () => $f->run(fn () => $ops->transfer($f->b->branch, $lusail, $f->wax, 2, $f->owner()))))->toBe(ErrorCode::StockInsufficient);

    // A failure after the "out" side is written rolls the whole transfer back.
    InventoryMovement::creating(function (InventoryMovement $m) {
        if ($m->type === InventoryMovement::TRANSFER_IN) {
            throw new RuntimeException('disk full');
        }
    });
    expect(fn () => $f->run(fn () => $ops->transfer($lusail, $f->b->branch, $f->wax, 2, $f->owner())))->toThrow(RuntimeException::class);
    expect(invStock($f, $f->wax))->toBe([1, 1])->and(invStock($f, $f->wax, $lusail->id))->toBe([3, 3])
        ->and($f->run(fn () => InventoryMovement::query()->whereIn('type', ['transfer_out', 'transfer_in'])->count()))->toBe(2);
});

it('receives purchase orders in parts and only what is outstanding', function () {
    $f = PosFixture::make($this);
    $pos = app(PurchaseOrders::class);
    $po = $f->run(fn () => $pos->saveDraft(null, $f->b->branch, Supplier::query()->create(['name' => 'S']), [['product' => $f->wax, 'quantity' => 10, 'unit_cost' => 1800]], $f->owner()));
    expect($po->reference)->toBe('PO-'.now('Asia/Qatar')->year.'-0001')->and($po->total_amount)->toBe(18000)
        ->and(invCode(fn () => $f->run(fn () => $pos->receive($po, [], $f->owner()))))->toBe(ErrorCode::InventoryInvalidTransition); // still a draft

    $f->run(fn () => $pos->markOrdered($po));
    $item = $f->run(fn () => $po->items()->sole());
    expect($f->run(fn () => $pos->receive($po, [$item->id => 4], $f->owner()))->status)->toBe('partially_received')
        ->and(invCode(fn () => $f->run(fn () => $pos->receive($po, [$item->id => 7], $f->owner()))))->toBe(ErrorCode::ValidationFailed)
        ->and($f->run(fn () => $pos->receive($po, [$item->id => 6], $f->owner()))->status)->toBe('received')
        ->and(invStock($f, $f->wax))->toBe([10, 10])
        ->and($f->wax->fresh()->cost_amount)->toBe(1800)
        ->and(invCode(fn () => $f->run(fn () => $pos->cancel($po))))->toBe(ErrorCode::InventoryInvalidTransition);
});

it('counts stock: snapshots, posts only the variance, and reports it', function () {
    $f = PosFixture::make($this);
    invReceive($f, $f->wax, 10, 2000);
    $takes = app(Stocktakes::class);
    $take = $f->run(fn () => $takes->start($f->b->branch, $f->owner()));
    expect(invCode(fn () => $f->run(fn () => $takes->start($f->b->branch, $f->owner()))))->toBe(ErrorCode::StocktakeOpen);

    // A sale during the count stays in the ledger.
    $f->openShift(0);
    $sale = $f->order([[ItemType::Product, $f->wax->public_id, 1]]);
    $f->run(fn () => app(CompletePosOrder::class)($sale, $f->owner(), [['method' => 'cash', 'amount' => 4500]]));

    $f->run(fn () => $takes->count($take, [$f->wax->id => 8]));
    $f->run(fn () => $takes->complete($take, $f->owner()));
    $report = $f->run(fn () => Stocktakes::variance($take->fresh()));

    expect($report)->toMatchArray(['counted' => 1, 'variance_units' => -2, 'variance_amount' => -4000])
        ->and($report['lines'][0])->toMatchArray(['expected' => 10, 'counted' => 8, 'variance' => -2])
        ->and($f->run(fn () => InventoryMovement::query()->where('type', 'stocktake')->sole()->quantity))->toBe(-2)
        ->and(invStock($f, $f->wax))->toBe([7, 7]) // 10 − 1 sold − 2 missing
        ->and(invCode(fn () => $f->run(fn () => $takes->count($take, [$f->wax->id => 1]))))->toBe(ErrorCode::InventoryInvalidTransition);
});

it('alerts the people who manage stock once when it falls to the threshold, and again after a refill', function () {
    $f = PosFixture::make($this);
    $ops = app(StockOperations::class);
    invReceive($f, $f->wax, 5);
    $f->run(fn () => $ops->setThreshold($f->b->branch, $f->wax, 3));
    $alerts = fn () => $f->run(fn () => InAppNotification::query()->where('event_key', 'inventory.low_stock')->where('notifiable_id', $f->owner()->id)->count());

    $f->run(fn () => $ops->adjust($f->b->branch, $f->wax, -1, 'damaged', $f->owner()));
    expect($alerts())->toBe(0);
    $f->run(fn () => $ops->adjust($f->b->branch, $f->wax, -1, 'damaged', $f->owner()));
    $f->run(fn () => $ops->adjust($f->b->branch, $f->wax, -1, 'damaged', $f->owner()));
    expect($alerts())->toBe(1)
        ->and($f->run(fn () => InAppNotification::query()->where('event_key', 'inventory.low_stock')->first()->body))->toContain('شمع')->toContain("\u{2068}3\u{2069}"); // the owner reads Arabic; it fired at 3

    invReceive($f, $f->wax, 5);
    $f->run(fn () => $ops->adjust($f->b->branch, $f->wax, -5, 'damaged', $f->owner()));
    expect($alerts())->toBe(2);
});

it('never lets two salons see or move each other’s stock', function () {
    $a = PosFixture::make($this);
    $b = PosFixture::make($this, 'salon-b');
    invReceive($a, $a->wax, 3);
    expect($b->run(fn () => InventoryMovement::query()->count()))->toBe(0)
        ->and($b->run(fn () => BranchStock::query()->count()))->toBe(0)
        ->and(DB::table('branch_stock')->where('salon_id', $a->b->salon->id)->count())->toBe(1);
});
