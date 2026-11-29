<?php

namespace App\Modules\Pos\Support;

use App\Core\Identity\Models\User;
use App\Modules\Inventory\Actions\StockLedger;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\Product;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderItem;

/**
 * Products sold and returned at the till move stock in the same transaction as the sale or the
 * refund (ADR-018): `sale` (−) at checkout, `return` (+) when refunded units come back.
 */
final class PosStock
{
    public function __construct(private readonly StockLedger $ledger) {}

    /** @param iterable<PosOrderItem> $items */
    public function sold(PosOrder $order, iterable $items, ?User $actor): void
    {
        foreach ($items as $item) {
            if ($product = $this->product($item)) {
                $this->ledger->move($order->branch_id, $product, InventoryMovement::SALE, -$item->quantity, ['source' => $item, 'actor' => $actor]);
            }
        }
    }

    /** @param list<array{item: PosOrderItem, quantity: int}> $parts */
    public function returned(PosOrder $order, array $parts, User $actor): void
    {
        foreach ($parts as $p) {
            if ($product = $this->product($p['item'])) {
                $this->ledger->move($order->branch_id, $product, InventoryMovement::RETURN, $p['quantity'], ['source' => $p['item'], 'actor' => $actor, 'reason' => 'refund']);
            }
        }
    }

    private function product(PosOrderItem $item): ?Product
    {
        return $item->type === ItemType::Product && $item->item_id !== null ? Product::withTrashed()->find($item->item_id) : null;
    }
}
