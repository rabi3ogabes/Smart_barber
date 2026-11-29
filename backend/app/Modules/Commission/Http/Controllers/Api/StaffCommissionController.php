<?php

namespace App\Modules\Commission\Http\Controllers\Api;

use App\Core\Authorization\Access;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Tenancy;
use App\Modules\Commission\Models\BarberCommission;
use App\Modules\Commission\Models\CommissionStatement;
use App\Modules\Commission\Support\CommissionPresenter as Present;
use App\Modules\Staff\Models\Barber;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The barber's own commissions in the staff app (ADR-018): this month so far (lines not yet on a
 * statement) and their statements. Nobody else's — another barber's statement is 404.
 *
 * @group Staff commissions
 */
final class StaffCommissionController
{
    public function index(Request $request): JsonResponse
    {
        $barber = $this->barber($request);
        $salon = Tenancy::current() ?? throw new AppException(ErrorCode::NotFound);
        $start = CarbonImmutable::now($salon->timezone ?: 'Asia/Qatar')->startOfMonth();
        $open = BarberCommission::query()->where('barber_id', $barber->id)->whereNull('statement_id')->where('occurred_at', '>=', $start->utc())
            ->selectRaw('kind, sum(commission_amount) as total')->groupBy('kind')->pluck('total', 'kind');
        $m = fn (int $v) => Present::money($v, $salon->currency);

        return ApiResponse::success([
            'this_month' => [
                'from' => $start->toDateString(), 'to' => $start->endOfMonth()->toDateString(),
                'services' => $m((int) ($open['service'] ?? 0)), 'products' => $m((int) ($open['product'] ?? 0)), 'tips' => $m((int) ($open['tip'] ?? 0)),
                'total' => $m((int) $open->sum()),
            ],
            'statements' => CommissionStatement::query()->with('barber')->where('barber_id', $barber->id)->latest('period_start')->limit(24)->get()
                ->map(fn (CommissionStatement $s) => Present::statement($s))->values()->all(),
        ]);
    }

    public function show(Request $request, string $statement): JsonResponse
    {
        $s = CommissionStatement::query()->with('barber')->where('public_id', $statement)->where('barber_id', $this->barber($request)->id)->first()
            ?? throw new AppException(ErrorCode::NotFound);

        return ApiResponse::success(Present::statement($s, true));
    }

    private function barber(Request $request): Barber
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(Access::scope($user, 'commission.view') !== null, 403);

        return Barber::query()->where('user_id', $user->id)->first() ?? throw new AppException(ErrorCode::NotFound);
    }
}
