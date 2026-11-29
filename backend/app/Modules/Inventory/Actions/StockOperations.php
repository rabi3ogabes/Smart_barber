<?php

namespace App\Modules\Inventory\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Branch;
use App\Modules\Inventory\Models\BranchStock;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Hand-made stock changes (ADR-018): an adjustment with a reason, use in a service, a transfer
 * between branches, and the low-stock threshold. Everything goes through StockLedger.
 */
final class StockOperations
{
    public function __construct(private readonly StockLedger $ledger) {}

    /** A correction (+/−) with a reason, e.g. "damaged", "returned to supplier", "found". */
    public function adjust(Branch $branch, Product $product, int $quantity, string $reason, User $actor): InventoryMovement
    {
        if ($quantity === 0) {
            throw new AppException(ErrorCode::ValidationFailed);
        }
        $m = $this->ledger->move($branch->id, $product, InventoryMovement::ADJUSTMENT, $quantity, ['reason' => $reason, 'actor' => $actor]);
        AuditLogger::record('inventory.adjusted', $product, [], ['branch' => $branch->public_id, 'quantity' => $quantity, 'reason' => $reason], $branch->salon_id, $actor);

        return $m;
    }

    /** Professional stock used on a client (optionally tied to a booking). */
    public function useInService(Branch $branch, Product $product, int $quantity, User $actor, ?Model $booking = null): InventoryMovement
    {
        if ($quantity < 1) {
            throw new AppException(ErrorCode::ValidationFailed);
        }

        return $this->ledger->move($branch->id, $product, InventoryMovement::SERVICE_USE, -$quantity, ['actor' => $actor, 'source' => $booking]);
    }

    /**
     * Moves stock from one branch to another: both movements commit together or not at all, and
     * the sending branch can't go below zero. Rows are locked in branch-id order, so two opposite
     * transfers can't deadlock.
     *
     * @return array{0: InventoryMovement, 1: InventoryMovement}
     */
    public function transfer(Branch $from, Branch $to, Product $product, int $quantity, User $actor, ?string $note = null): array
    {
        if ($quantity < 1 || $from->id === $to->id) {
            throw new AppException(ErrorCode::ValidationFailed);
        }

        return DB::transaction(function () use ($from, $to, $product, $quantity, $actor, $note) {
            foreach (collect([$from->id, $to->id])->sort() as $id) {
                $this->ledger->lock($id, $product->id);
            }
            $group = (string) Str::ulid();
            $unitCost = $product->cost_amount;
            $out = $this->ledger->move($from->id, $product, InventoryMovement::TRANSFER_OUT, -$quantity, ['transfer_group' => $group, 'actor' => $actor, 'reason' => $note, 'unit_cost' => $unitCost]);
            $in = $this->ledger->move($to->id, $product, InventoryMovement::TRANSFER_IN, $quantity, ['transfer_group' => $group, 'actor' => $actor, 'reason' => $note, 'unit_cost' => $unitCost]);

            return [$out, $in];
        });
    }

    public function setThreshold(Branch $branch, Product $product, ?int $threshold): BranchStock
    {
        return DB::transaction(function () use ($branch, $product, $threshold) {
            $stock = $this->ledger->lock($branch->id, $product->id);
            $stock->low_stock_threshold = $threshold;
            if (! $stock->isLow()) {
                $stock->low_alerted_at = null;
            }
            $stock->save();

            return $stock;
        });
    }
}
