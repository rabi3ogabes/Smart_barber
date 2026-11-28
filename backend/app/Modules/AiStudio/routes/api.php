<?php

use App\Modules\AiStudio\Http\Controllers\Api\CustomerStudioController;
use Illuminate\Support\Facades\Route;

/*
| AI Hair Studio for the customer app (api-map.md → Phase 9), gated by the salon's `ai_studio`
| feature. Generation is queued; the app polls the generation and gets a live event on finish.
*/
Route::prefix('customer/ai-studio')->name('api.customer.ai-studio.')->middleware(['auth:customer', 'throttle:api'])->group(function (): void {
    Route::get('/', [CustomerStudioController::class, 'overview'])->name('overview');
    Route::get('options', [CustomerStudioController::class, 'options'])->name('options');
    Route::post('sessions', [CustomerStudioController::class, 'startSession'])->middleware(['idempotent:optional', 'throttle:6,1'])->name('sessions.store');
    Route::delete('sessions/{session}', [CustomerStudioController::class, 'deleteSession'])->name('sessions.destroy');
    Route::post('sessions/{session}/generations', [CustomerStudioController::class, 'generate'])->middleware('idempotent')->name('generations.store');
    Route::get('generations/{generation}', [CustomerStudioController::class, 'generation'])->name('generations.show');
    Route::post('generations/{generation}/save', [CustomerStudioController::class, 'save'])->name('generations.save');
    Route::delete('generations/{generation}/save', [CustomerStudioController::class, 'save'])->name('generations.unsave');
    Route::get('generations/{generation}/share', [CustomerStudioController::class, 'share'])->name('generations.share');
    Route::post('recommendations', [CustomerStudioController::class, 'recommend'])->name('recommendations');
});
