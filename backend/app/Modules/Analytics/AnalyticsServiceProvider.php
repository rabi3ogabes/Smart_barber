<?php

namespace App\Modules\Analytics;

use Illuminate\Support\ServiceProvider;

/**
 * Analytics module (L7): daily aggregates, KPI queries and CSV export (ADR-017). It only reads
 * other modules' tables; nothing listens to it.
 */
final class AnalyticsServiceProvider extends ServiceProvider {}
