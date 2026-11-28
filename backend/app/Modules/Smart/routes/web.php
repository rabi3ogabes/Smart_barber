<?php

use App\Modules\Smart\Http\Controllers\Api\StaffQueueController;
use App\Modules\Smart\Http\Controllers\Web\QueuePageController;
use App\Modules\Smart\Http\Controllers\Web\SmartSettingsController;
use Illuminate\Support\Facades\Route;

/*
| Queue board and smart settings (inside the salon subdomain group). The board's JSON endpoints are
| the staff app's (StaffQueueController), on the session.
*/
Route::middleware(['feature:smart_queue', 'can:queue.view'])->group(function (): void {
    Route::get('queue', QueuePageController::class)->name('queue');
    Route::get('queue/board', [StaffQueueController::class, 'board'])->name('queue.board');
    Route::post('queue/walk-ins', [StaffQueueController::class, 'store'])->name('queue.store');
    Route::post('queue/call-next', [StaffQueueController::class, 'callNext'])->name('queue.call-next');
    Route::post('queue/{entry}/call', [StaffQueueController::class, 'call'])->name('queue.call');
    Route::post('queue/{entry}/assign', [StaffQueueController::class, 'assign'])->name('queue.assign');
    Route::post('queue/{entry}/start', [StaffQueueController::class, 'start'])->name('queue.start');
    Route::post('queue/{entry}/finish', [StaffQueueController::class, 'finish'])->name('queue.finish');
    Route::post('queue/{entry}/left', [StaffQueueController::class, 'left'])->name('queue.left');
    Route::post('queue/{entry}/reorder', [StaffQueueController::class, 'reorder'])->name('queue.reorder');
});
Route::get('settings/smart', [SmartSettingsController::class, 'show'])->middleware('can:salon.settings.view')->name('settings.smart');
Route::put('settings/smart', [SmartSettingsController::class, 'update'])->middleware('can:salon.settings.view')->name('settings.smart.update');
