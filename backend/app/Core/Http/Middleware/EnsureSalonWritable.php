<?php

namespace App\Core\Http\Middleware;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * A suspended salon (unpaid, or ended subscription — ADR-019) can still sign in and read
 * everything, but changes nothing: every write is refused with 423 SALON_READ_ONLY, except the
 * ones that get it out of that state (billing, signing out, language, ending a support session).
 */
final class EnsureSalonWritable
{
    /** Route-name prefixes that stay writable while suspended. */
    public const ALLOWED = ['logout', 'locale', 'billing.', 'support-access.', 'two-factor.', 'staff.auth.', 'staff.devices.'];

    public function handle(Request $request, Closure $next): Response
    {
        $salon = Tenancy::current();
        if ($salon !== null && $salon->status === Salon::STATUS_SUSPENDED && ! $request->isMethodSafe()
            && ! Str::startsWith((string) $request->route()?->getName(), self::ALLOWED)) {
            throw new AppException(ErrorCode::SalonReadOnly);
        }

        return $next($request);
    }
}
