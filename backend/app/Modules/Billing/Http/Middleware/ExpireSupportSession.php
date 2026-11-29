<?php

namespace App\Modules\Billing\Http\Middleware;

use App\Modules\Billing\Actions\SupportAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Ends a support session after an hour (ADR-019). */
final class ExpireSupportSession
{
    public function __construct(private readonly SupportAccess $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (SupportAccess::expired($request)) {
            $this->access->end($request, 'expired');

            return redirect('/login');
        }

        return $next($request);
    }
}
