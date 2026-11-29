<?php

namespace App\Modules\Inventory;

use App\Modules\Inventory\Models\BranchStock;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\ProductCategory;
use App\Modules\Inventory\Models\PurchaseOrder;
use App\Modules\Inventory\Models\Stocktake;
use App\Modules\Inventory\Models\Supplier;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/**
 * Inventory module (L4): products, the stock ledger per branch, suppliers, purchase orders and
 * stocktakes (ADR-018). The POS writes sales and returns through StockLedger.
 */
final class InventoryServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap([
            'product' => Product::class, 'product_category' => ProductCategory::class, 'purchase_order' => PurchaseOrder::class,
            'stocktake' => Stocktake::class, 'branch_stock' => BranchStock::class, 'supplier' => Supplier::class,
        ]);
    }
}
