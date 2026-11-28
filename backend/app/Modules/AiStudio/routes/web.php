<?php

use App\Modules\AiStudio\Http\Controllers\Web\StudioSettingsController;
use Illuminate\Support\Facades\Route;

/*
| AI Hair Studio settings and usage (inside the salon subdomain group), gated by the `ai_studio`
| feature and ai_studio.manage.
*/
Route::middleware(['feature:ai_studio', 'can:ai_studio.manage'])->group(function (): void {
    Route::get('ai-studio', [StudioSettingsController::class, 'show'])->name('ai-studio.settings');
    Route::put('ai-studio', [StudioSettingsController::class, 'update'])->name('ai-studio.settings.update');
});
