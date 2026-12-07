<?php

use App\Modules\Nearby\Http\Controllers\Web\NearbyController;
use Illuminate\Support\Facades\Route;

/* Nearby alerts (inside the salon subdomain group). The page shows the unlock offer when locked. */
Route::get('nearby', [NearbyController::class, 'index'])->name('nearby.index');
Route::put('nearby/settings', [NearbyController::class, 'settings'])->name('nearby.settings');
Route::put('nearby/branches/{branch}/zone', [NearbyController::class, 'zone'])->name('nearby.zone');
