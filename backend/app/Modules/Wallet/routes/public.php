<?php

use App\Modules\Wallet\Http\Controllers\Public\PublicCardController;
use Illuminate\Support\Facades\Route;

/* The public wallet card on the root domain: /w/{40-character token}. */
Route::prefix('w/{token}')->where(['token' => '[A-Za-z0-9]{40}'])->middleware('throttle:wallet-card')->name('wallet.card')->group(function (): void {
    Route::get('/', [PublicCardController::class, 'show']);
    Route::get('pass.pkpass', [PublicCardController::class, 'apple'])->name('.apple');
    Route::get('google', [PublicCardController::class, 'google'])->name('.google');
    Route::get('strip.png', [PublicCardController::class, 'strip'])->name('.strip');
    Route::get('icon.png', [PublicCardController::class, 'icon'])->name('.icon');
});
