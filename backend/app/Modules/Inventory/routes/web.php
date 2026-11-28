<?php

use App\Modules\Inventory\Http\Controllers\Web\ProductController;
use Illuminate\Support\Facades\Route;

/*
| Products (Phase 6: the POS catalog). Stock screens arrive in Phase 13.
*/
Route::get('products', [ProductController::class, 'index'])->middleware('can:inventory.view')->name('products.index');
Route::post('products', [ProductController::class, 'store'])->name('products.store');
Route::put('products/{product}', [ProductController::class, 'update'])->name('products.update');
Route::post('product-categories', [ProductController::class, 'storeCategory'])->name('product-categories.store');
