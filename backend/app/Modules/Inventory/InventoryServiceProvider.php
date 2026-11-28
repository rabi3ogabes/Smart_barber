<?php

namespace App\Modules\Inventory;

use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\ProductCategory;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/**
 * Inventory module (L4). Phase 6 ships only the product catalog the POS sells from; stock, suppliers,
 * purchase orders and stocktakes are Phase 13.
 */
final class InventoryServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap(['product' => Product::class, 'product_category' => ProductCategory::class]);
    }
}
