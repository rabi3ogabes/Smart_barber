<?php

namespace App\Modules\Billing\Http\Controllers\Web;

use App\Core\Tenancy\Tenancy;
use App\Modules\Billing\Actions\SupportAccess;
use App\Modules\Billing\Models\Impersonation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The salon's side of support access (ADR-019): redeeming the admin's one-time link, ending the
 * session, and Settings → Support access, where owners see every session with its reason.
 */
final class SupportAccessController
{
    public function redeem(Request $request, string $token, SupportAccess $access): RedirectResponse
    {
        $access->redeem(Tenancy::current() ?? abort(404), $token, $request);

        return redirect('/');
    }

    public function end(Request $request, SupportAccess $access): RedirectResponse|\Symfony\Component\HttpFoundation\Response
    {
        $access->end($request);

        return Inertia::location('http://'.config('smartbarber.admin_subdomain').'.'.config('smartbarber.domain').'/');
    }

    public function index(): Response
    {
        return Inertia::render('Settings/SupportAccess', [
            'sessions' => Impersonation::query()->where('salon_id', Tenancy::id())->with(['admin', 'user'])->latest('id')->limit(100)->get()
                ->map(fn (Impersonation $i) => [
                    'id' => $i->public_id, 'admin' => $i->admin?->name, 'as' => $i->user?->name, 'reason' => $i->reason,
                    'requested_at' => $i->created_at->toIso8601ZuluString(), 'started_at' => $i->started_at?->toIso8601ZuluString(),
                    'ended_at' => $i->ended_at?->toIso8601ZuluString(),
                ])->values(),
        ]);
    }
}
