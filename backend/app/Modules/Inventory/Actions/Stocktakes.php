<?php

namespace App\Modules\Inventory\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Branch;
use App\Modules\Inventory\Models\BranchStock;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\Stocktake;
use Illuminate\Support\Facades\DB;

/**
 * Stock counts (ADR-018). Starting a count snapshots what the ledger says each active product
 * should be (expected). People enter what they counted; completing posts one `stocktake`
 * movement per counted line for the variance (counted − expected). Lines left uncounted change
 * nothing. Sales during the count stay in the ledger: the count describes the shelf when it began.
 * One open count per branch.
 */
final class Stocktakes
{
    public function __construct(private readonly StockLedger $ledger) {}

    public function start(Branch $branch, User $actor, ?string $notes = null): Stocktake
    {
        return DB::transaction(function () use ($branch, $actor, $notes) {
            Branch::query()->whereKey($branch->id)->lockForUpdate()->first();
            if (Stocktake::query()->where('branch_id', $branch->id)->where('status', Stocktake::COUNTING)->exists()) {
                throw new AppException(ErrorCode::StocktakeOpen);
            }
            $take = Stocktake::query()->create(['branch_id' => $branch->id, 'started_by' => $actor->id, 'notes' => $notes]);
            $onHand = BranchStock::query()->where('branch_id', $branch->id)->pluck('on_hand', 'product_id');
            foreach (Product::query()->where('is_active', true)->orderBy('id')->get() as $p) {
                $take->lines()->create(['product_id' => $p->id, 'expected_qty' => (int) ($onHand[$p->id] ?? 0), 'unit_cost' => $p->cost_amount]);
            }

            return $take;
        });
    }

    /** @param array<int, int|null> $counts product id => counted (null clears) */
    public function count(Stocktake $take, array $counts): Stocktake
    {
        return DB::transaction(function () use ($take, $counts) {
            $take = $this->open($take);
            foreach ($take->lines()->whereIn('product_id', array_keys($counts))->get() as $line) {
                $c = $counts[$line->product_id];
                if ($c !== null && $c < 0) {
                    throw new AppException(ErrorCode::ValidationFailed);
                }
                $line->forceFill(['counted_qty' => $c])->save();
            }
            $take->touch();

            return $take;
        });
    }

    public function complete(Stocktake $take, User $actor): Stocktake
    {
        return DB::transaction(function () use ($take, $actor) {
            $take = $this->open($take);
            foreach ($take->lines()->whereNotNull('counted_qty')->get() as $line) {
                $variance = (int) $line->counted_qty - $line->expected_qty;
                $line->forceFill(['variance' => $variance])->save();
                if ($variance !== 0) {
                    $this->ledger->move($take->branch_id, Product::withTrashed()->findOrFail($line->product_id), InventoryMovement::STOCKTAKE, $variance,
                        ['unit_cost' => $line->unit_cost, 'source' => $take, 'actor' => $actor, 'reason' => 'stocktake']);
                }
            }
            $take->forceFill(['status' => Stocktake::COMPLETED, 'completed_by' => $actor->id, 'completed_at' => now()])->save();

            return $take;
        });
    }

    public function cancel(Stocktake $take): Stocktake
    {
        return DB::transaction(function () use ($take) {
            $take = $this->open($take);
            $take->forceFill(['status' => Stocktake::CANCELLED])->save();

            return $take;
        });
    }

    /**
     * Lines whose count differs from the expected quantity, with the value of the difference.
     *
     * @return array{lines: list<array<string, mixed>>, counted: int, uncounted: int, variance_units: int, variance_amount: int}
     */
    public static function variance(Stocktake $take): array
    {
        $lines = $take->lines()->with('product')->get();
        $diff = $lines->filter(fn ($l) => $l->counted_qty !== null && (int) $l->counted_qty !== $l->expected_qty);

        return [
            'lines' => $diff->map(fn ($l) => [
                'product' => ['id' => $l->product?->public_id, 'name' => $l->product?->getTranslations('name'), 'sku' => $l->product?->sku],
                'expected' => $l->expected_qty, 'counted' => (int) $l->counted_qty, 'variance' => (int) $l->counted_qty - $l->expected_qty,
                'value_amount' => ((int) $l->counted_qty - $l->expected_qty) * $l->unit_cost,
            ])->values()->all(),
            'counted' => $lines->whereNotNull('counted_qty')->count(),
            'uncounted' => $lines->whereNull('counted_qty')->count(),
            'variance_units' => (int) $diff->sum(fn ($l) => (int) $l->counted_qty - $l->expected_qty),
            'variance_amount' => (int) $diff->sum(fn ($l) => ((int) $l->counted_qty - $l->expected_qty) * $l->unit_cost),
        ];
    }

    private function open(Stocktake $take): Stocktake
    {
        $take = Stocktake::query()->whereKey($take->id)->lockForUpdate()->firstOrFail();
        if ($take->status !== Stocktake::COUNTING) {
            throw new AppException(ErrorCode::InventoryInvalidTransition);
        }

        return $take;
    }
}
