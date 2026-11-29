<?php

use App\Modules\Analytics\Http\Controllers\Web\AnalyticsController;
use Illuminate\Support\Facades\Route;

/*
| Analytics (api-map.md → Phase 12): the dashboard home, reports and the CSV export. Inside the
| salon subdomain group; permissions narrow what each page shows (AnalyticsView).
*/
Route::get('/', [AnalyticsController::class, 'dashboard'])->middleware('can:dashboard.view')->name('dashboard');
Route::get('reports', [AnalyticsController::class, 'reports'])->middleware('can:analytics.view')->name('reports');
Route::get('reports/export.csv', [AnalyticsController::class, 'export'])->middleware('can:analytics.export')->name('reports.export');
