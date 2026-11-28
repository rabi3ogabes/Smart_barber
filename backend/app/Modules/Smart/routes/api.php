<?php

use App\Modules\Smart\Http\Controllers\Api\BarberMatchController;
use App\Modules\Smart\Http\Controllers\Api\CustomerQueueController;
use App\Modules\Smart\Http\Controllers\Api\CustomerRebookingController;
use App\Modules\Smart\Http\Controllers\Api\StaffQueueController;
use Illuminate\Support\Facades\Route;

/*
| Smart features (api-map.md → Phase 10): barber matching, rebooking reminders, the walk-in queue.
*/
Route::prefix('customer')->name('api.customer.')->middleware(['auth:customer', 'throttle:api'])->group(function (): void {
    Route::get('barber-matches', BarberMatchController::class)->name('barber-matches');
    Route::get('rebooking', [CustomerRebookingController::class, 'show'])->name('rebooking.show');
    Route::post('rebooking/snooze', [CustomerRebookingController::class, 'snooze'])->name('rebooking.snooze');
    Route::get('queue', [CustomerQueueController::class, 'show'])->name('queue.show');
    Route::get('queue/estimate', [CustomerQueueController::class, 'estimate'])->name('queue.estimate');
    Route::post('queue', [CustomerQueueController::class, 'join'])->middleware('idempotent')->name('queue.join');
    Route::delete('queue/{entry}', [CustomerQueueController::class, 'leave'])->name('queue.leave');
});

Route::prefix('staff')->name('api.staff.')->middleware(['auth:staff', 'tenant.token', 'throttle:api'])->group(function (): void {
    Route::get('queue', [StaffQueueController::class, 'board'])->name('queue.board');
    Route::post('queue', [StaffQueueController::class, 'store'])->middleware('idempotent')->name('queue.store');
    Route::post('queue/call-next', [StaffQueueController::class, 'callNext'])->middleware('idempotent:optional')->name('queue.call-next');
    Route::post('queue/{entry}/call', [StaffQueueController::class, 'call'])->name('queue.call');
    Route::post('queue/{entry}/assign', [StaffQueueController::class, 'assign'])->name('queue.assign');
    Route::post('queue/{entry}/start', [StaffQueueController::class, 'start'])->middleware('idempotent:optional')->name('queue.start');
    Route::post('queue/{entry}/finish', [StaffQueueController::class, 'finish'])->middleware('idempotent:optional')->name('queue.finish');
    Route::post('queue/{entry}/left', [StaffQueueController::class, 'left'])->name('queue.left');
    Route::post('queue/{entry}/reorder', [StaffQueueController::class, 'reorder'])->name('queue.reorder');
});
