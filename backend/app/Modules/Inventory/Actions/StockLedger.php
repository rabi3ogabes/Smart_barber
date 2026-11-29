<?php

namespace App\Modules\Inventory\Actions;

use App\Core\Contracts\NotificationChannel;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Tenancy;
use App\Modules\Inventory\Models\BranchStock;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The only writer of stock (ADR-018). Each call appends one movement and moves the branch's cached
 * `on_hand` by the same amount, under a row lock, in the caller's transaction — so the cache always
 * equals the sum of the ledger.
 *
 * Sales and use in a service may take stock below zero (the product physically left the shelf;
 * the count is fixed later); every other movement refuses to (409 STOCK_INSUFFICIENT).
 * Crossing the branch's low-stock threshold queues one alert until stock is back above it.
 */
final class StockLedger
{
    public function __construct(private readonly NotificationChannel $notify) {}

    /**
     * @param  array{unit_cost?: int, source?: Model|null, reason?: string|null, actor?: Model|null, transfer_group?: string|null}  $o
     */
    public function move(int $branchId, Product $product, string $type, int $quantity, array $o = []): InventoryMovement
    {
        return DB::transaction(function () use ($branchId, $product, $type, $quantity, $o) {
            $stock = $this->lock($branchId, $product->id);
            $mayGoNegative = in_array($type, [InventoryMovement::SALE, InventoryMovement::SERVICE_USE], true);
            if ($quantity < 0 && ! $mayGoNegative && $stock->on_hand + $quantity < 0) {
                throw new AppException(ErrorCode::StockInsufficient, data: ['on_hand' => $stock->on_hand]);
            }
            $source = $o['source'] ?? null;
            $actor = $o['actor'] ?? null;
            $movement = InventoryMovement::query()->create([
                'branch_id' => $branchId, 'product_id' => $product->id, 'type' => $type, 'quantity' => $quantity,
                'unit_cost' => $o['unit_cost'] ?? $product->cost_amount,
                'source_type' => $source?->getMorphClass(), 'source_id' => $source?->getKey(),
                'transfer_group' => $o['transfer_group'] ?? null, 'reason' => $o['reason'] ?? null,
                'actor_type' => $actor?->getMorphClass(), 'actor_id' => $actor?->getKey(),
            ]);
            $stock->on_hand += $quantity;
            $this->watchThreshold($stock);
            $stock->save();

            return $movement;
        });
    }

    /** The branch's stock row for a product, created if needed, locked for this transaction. */
    public function lock(int $branchId, int $productId): BranchStock
    {
        $row = BranchStock::query()->where('branch_id', $branchId)->where('product_id', $productId)->lockForUpdate()->first();
        if ($row !== null) {
            return $row;
        }
        BranchStock::query()->insertOrIgnore([[
            'salon_id' => Tenancy::id(), 'branch_id' => $branchId, 'product_id' => $productId, 'on_hand' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]]);

        return BranchStock::query()->where('branch_id', $branchId)->where('product_id', $productId)->lockForUpdate()->firstOrFail();
    }

    private function watchThreshold(BranchStock $stock): void
    {
        if ($stock->isLow() && $stock->low_alerted_at === null) {
            $stock->low_alerted_at = now();
            $product = Product::withTrashed()->find($stock->product_id);
            $branch = Branch::withTrashed()->find($stock->branch_id);
            $this->notify->notify($stock, 'inventory.low_stock', [
                'product_name' => $product?->getTranslations('name') ?? [], 'branch_name' => $branch?->getTranslations('name') ?? [],
                'on_hand' => (string) $stock->on_hand, 'threshold' => (string) $stock->low_stock_threshold,
            ]);
        } elseif (! $stock->isLow() && $stock->low_alerted_at !== null) {
            $stock->low_alerted_at = null; // back above the threshold: the next dip alerts again
        }
    }
}
