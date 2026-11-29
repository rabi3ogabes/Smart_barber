<?php

use App\Modules\Assistant\Http\Controllers\Web\AssistantController;
use Illuminate\Support\Facades\Route;

/*
| Business assistant (api-map.md → Phase 12): the full page, and the JSON the page and the side
| drawer use. Inside the salon subdomain group. The two GETs with an id sit outside the `can:`
| group (the controller checks `assistant.use` and that the record is the user's own).
*/
Route::middleware('feature:assistant')->group(function (): void {
    Route::middleware('can:assistant.use')->group(function (): void {
        Route::get('assistant', [AssistantController::class, 'page'])->name('assistant');
        Route::get('assistant/conversations', [AssistantController::class, 'index'])->name('assistant.conversations');
        Route::delete('assistant/conversations/{conversation}', [AssistantController::class, 'destroy'])->name('assistant.conversations.destroy');
        Route::post('assistant/messages', [AssistantController::class, 'ask'])->middleware('throttle:20,1')->name('assistant.ask');
    });
    Route::get('assistant/conversations/{conversation}', [AssistantController::class, 'show'])->name('assistant.conversations.show');
    Route::get('assistant/messages/{message}', [AssistantController::class, 'message'])->name('assistant.messages.show');
});
