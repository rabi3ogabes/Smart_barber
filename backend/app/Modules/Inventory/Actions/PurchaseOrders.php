<?php

namespace App\Modules\Inventory\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\PurchaseOrder;
use App\Modules\Inventory\Models\Supplier;
use Illuminate\Support\Facades\DB;

/**
 * Purchase orders (ADR-018): draft → ordered → partially_received → received; a draft or an
 * ordered PO can be cancelled. Receiving writes one `purchase` movement per line received, at the
 * PO's unit cost, and sets the product's cost to the latest received cost.
 */
final class PurchaseOrders
{
    public function __construct(private readonly StockLedger $ledger) {}

    /**
     * @param  list<array{product: Product, quantity: int, unit_cost: int}>  $lines
     */
    public function saveDraft(?PurchaseOrder $po, Branch $branch, Supplier $supplier, array $lines, User $actor, ?string $expectedOn = null, ?string $notes = null): PurchaseOrder
    {
        if ($lines === []) {
            throw new AppException(ErrorCode::ValidationFailed);
        }

        return DB::transaction(function () use ($po, $branch, $supplier, $lines, $actor, $expectedOn, $notes) {
            if ($po !== null) {
                $po = PurchaseOrder::query()->whereKey($po->id)->lockForUpdate()->firstOrFail();
                if ($po->status !== PurchaseOrder::DRAFT) {
                    throw new AppException(ErrorCode::InventoryInvalidTransition);
                }
                $po->items()->delete();
            } else {
                $salon = Salon::query()->findOrFail($branch->salon_id);
                $po = new PurchaseOrder(['reference' => $this->nextReference($salon), 'currency' => $salon->currency, 'created_by' => $actor->id]);
            }
            $po->fill(['branch_id' => $branch->id, 'supplier_id' => $supplier->id, 'expected_on' => $expectedOn, 'notes' => $notes])->save();
            $total = 0;
            foreach ($lines as $l) {
                if ($l['quantity'] < 1 || $l['unit_cost'] < 0) {
                    throw new AppException(ErrorCode::ValidationFailed);
                }
                $po->items()->create(['product_id' => $l['product']->id, 'qty_ordered' => $l['quantity'], 'unit_cost' => $l['unit_cost']]);
                $total += $l['quantity'] * $l['unit_cost'];
            }
            $po->forceFill(['total_amount' => $total])->save();

            return $po->refresh();
        });
    }

    public function markOrdered(PurchaseOrder $po): PurchaseOrder
    {
        return $this->transition($po, [PurchaseOrder::DRAFT], fn (PurchaseOrder $p) => $p->forceFill(['status' => PurchaseOrder::ORDERED, 'ordered_at' => now()]));
    }

    public function cancel(PurchaseOrder $po): PurchaseOrder
    {
        return $this->transition($po, [PurchaseOrder::DRAFT, PurchaseOrder::ORDERED], fn (PurchaseOrder $p) => $p->forceFill(['status' => PurchaseOrder::CANCELLED, 'cancelled_at' => now()]));
    }

    /**
     * Receives some or all of what's outstanding. More than outstanding is refused.
     *
     * @param  array<int, int>  $received  purchase_order_item id => quantity now received
     */
    public function receive(PurchaseOrder $po, array $received, User $actor): PurchaseOrder
    {
        return DB::transaction(function () use ($po, $received, $actor) {
            $po = PurchaseOrder::query()->whereKey($po->id)->lockForUpdate()->firstOrFail();
            if (! in_array($po->status, [PurchaseOrder::ORDERED, PurchaseOrder::PARTIAL], true)) {
                throw new AppException(ErrorCode::InventoryInvalidTransition);
            }
            $any = false;
            foreach ($po->items()->lockForUpdate()->get() as $item) {
                $qty = (int) ($received[$item->id] ?? 0);
                if ($qty === 0) {
                    continue;
                }
                if ($qty < 0 || $item->qty_received + $qty > $item->qty_ordered) {
                    throw new AppException(ErrorCode::ValidationFailed);
                }
                $product = Product::withTrashed()->findOrFail($item->product_id);
                $this->ledger->move($po->branch_id, $product, InventoryMovement::PURCHASE, $qty, ['unit_cost' => $item->unit_cost, 'source' => $po, 'actor' => $actor]);
                $item->forceFill(['qty_received' => $item->qty_received + $qty])->save();
                $product->forceFill(['cost_amount' => $item->unit_cost])->save();
                $any = true;
            }
            if (! $any) {
                throw new AppException(ErrorCode::ValidationFailed);
            }
            $done = $po->items()->get()->every(fn ($i) => $i->qty_received >= $i->qty_ordered);
            $po->forceFill(['status' => $done ? PurchaseOrder::RECEIVED : PurchaseOrder::PARTIAL, 'received_at' => $done ? now() : null])->save();

            return $po->refresh();
        });
    }

    /**
     * @param  list<string>  $from
     * @param  callable(PurchaseOrder): PurchaseOrder  $apply
     */
    private function transition(PurchaseOrder $po, array $from, callable $apply): PurchaseOrder
    {
        return DB::transaction(function () use ($po, $from, $apply) {
            $po = PurchaseOrder::query()->whereKey($po->id)->lockForUpdate()->firstOrFail();
            if (! in_array($po->status, $from, true)) {
                throw new AppException(ErrorCode::InventoryInvalidTransition);
            }
            $apply($po)->save();

            return $po;
        });
    }

    /** PO-2026-0001, gapless per salon and year (the salon row is locked). */
    private function nextReference(Salon $salon): string
    {
        Salon::query()->whereKey($salon->id)->lockForUpdate()->first();
        $year = now($salon->timezone ?: 'Asia/Qatar')->year;
        $count = PurchaseOrder::query()->where('reference', 'like', "PO-{$year}-%")->count();

        return sprintf('PO-%d-%04d', $year, $count + 1);
    }
}
