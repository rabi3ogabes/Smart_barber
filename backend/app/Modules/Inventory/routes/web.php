<?php

use App\Modules\Inventory\Http\Controllers\Web\InventoryController;
use App\Modules\Inventory\Http\Controllers\Web\ProductController;
use App\Modules\Inventory\Http\Controllers\Web\PurchasingController;
use Illuminate\Support\Facades\Route;

/*
| Products (Phase 6) and inventory (Phase 13, ADR-018; api-map.md → Phase 13). Inventory screens
| need the plan's `inventory` feature. GETs that take an id or a query sit outside the `can:`
| groups; their controllers check the permission in the record's branch.
*/
Route::get('products', [ProductController::class, 'index'])->middleware('can:inventory.view')->name('products.index');
Route::post('products', [ProductController::class, 'store'])->name('products.store');
Route::put('products/{product}', [ProductController::class, 'update'])->name('products.update');
Route::post('product-categories', [ProductController::class, 'storeCategory'])->name('product-categories.store');
// Barcode / SKU lookup for the POS scanner and the inventory screens (pos.access or inventory.view, checked inside).
Route::get('products/lookup', [InventoryController::class, 'lookup'])->name('products.lookup');

Route::middleware('feature:inventory')->group(function (): void {
    Route::get('inventory', [InventoryController::class, 'page'])->middleware('can:inventory.view')->name('inventory');
    Route::get('inventory/movements', [InventoryController::class, 'movements'])->name('inventory.movements');
    Route::post('inventory/adjustments', [InventoryController::class, 'adjust'])->middleware('can:inventory.adjust')->name('inventory.adjust');
    Route::post('inventory/service-use', [InventoryController::class, 'useInService'])->middleware('can:inventory.adjust')->name('inventory.service-use');
    Route::post('inventory/transfers', [InventoryController::class, 'transfer'])->middleware('can:inventory.transfer')->name('inventory.transfer');
    Route::put('inventory/thresholds', [InventoryController::class, 'threshold'])->middleware('can:inventory.manage')->name('inventory.threshold');

    Route::middleware('can:purchase_order.manage')->group(function (): void {
        Route::get('inventory/purchase-orders', [PurchasingController::class, 'purchaseOrders'])->name('purchase-orders');
        Route::post('inventory/purchase-orders', [PurchasingController::class, 'savePurchaseOrder'])->name('purchase-orders.store');
        Route::put('inventory/purchase-orders/{po}', [PurchasingController::class, 'savePurchaseOrder'])->name('purchase-orders.update');
        Route::post('inventory/purchase-orders/{po}/{action}', [PurchasingController::class, 'transitionPurchaseOrder'])->whereIn('action', ['order', 'cancel', 'receive'])->name('purchase-orders.transition');
        Route::post('inventory/suppliers', [PurchasingController::class, 'saveSupplier'])->name('suppliers.store');
        Route::put('inventory/suppliers/{supplier}', [PurchasingController::class, 'saveSupplier'])->name('suppliers.update');
    });
    Route::get('inventory/purchase-orders/{po}', [PurchasingController::class, 'showPurchaseOrder'])->name('purchase-orders.show');

    Route::get('inventory/stocktakes', [PurchasingController::class, 'stocktakes'])->middleware('can:inventory.view')->name('stocktakes');
    Route::get('inventory/stocktakes/{stocktake}', [PurchasingController::class, 'showStocktake'])->name('stocktakes.show');
    Route::middleware('can:stocktake.perform')->group(function (): void {
        Route::post('inventory/stocktakes', [PurchasingController::class, 'startStocktake'])->name('stocktakes.store');
        Route::put('inventory/stocktakes/{stocktake}/counts', [PurchasingController::class, 'countStocktake'])->name('stocktakes.counts');
        Route::post('inventory/stocktakes/{stocktake}/{action}', [PurchasingController::class, 'finishStocktake'])->whereIn('action', ['complete', 'cancel'])->name('stocktakes.finish');
    });
});
