<?php

use App\Modules\Commission\Http\Controllers\Api\StaffCommissionController;
use App\Modules\Inventory\Http\Controllers\Web\InventoryController;
use Illuminate\Support\Facades\Route;

/*
| Staff app (api-map.md → Phase 13): my commissions; barcode lookup and "used in a service".
*/
Route::prefix('staff')->name('api.staff.')->middleware(['auth:staff', 'tenant.token', 'throttle:api'])->group(function (): void {
    Route::middleware('feature:commission')->group(function (): void {
        Route::get('me/commissions', [StaffCommissionController::class, 'index'])->name('commissions.index');
        Route::get('me/commissions/{statement}', [StaffCommissionController::class, 'show'])->name('commissions.show');
    });
    Route::get('products/lookup', [InventoryController::class, 'lookup'])->name('products.lookup');
    Route::post('inventory/service-use', [InventoryController::class, 'useInService'])->middleware(['feature:inventory', 'can:inventory.adjust', 'idempotent:optional'])->name('inventory.service-use');
});
