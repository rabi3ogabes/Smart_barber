<?php

namespace App\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Counts API requests per salon and day (Super Admin "API usage", ADR-019). The staff API's tenant
 * middleware leaves the salon on the request; everything else counts under salon 0. Counting never
 * fails a request.
 */
final class CountApiRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        try {
            $salonId = (int) $request->attributes->get('salon_id', 0);
            DB::statement('INSERT INTO api_usage_daily (day, salon_id, requests) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE requests = requests + 1', [now()->utc()->toDateString(), $salonId]);
        } catch (Throwable $e) {
            report($e);
        }

        return $response;
    }
}
