<?php

namespace App\Modules\Pos\Http\Controllers\Web;

use App\Core\Authorization\Access;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Core\Money\Money;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Tenancy;
use App\Modules\Pos\Actions\CashShifts;
use App\Modules\Pos\Models\CashMovement;
use App\Modules\Pos\Models\CashShift;
use App\Modules\Pos\Support\PosAccess;
use App\Modules\Pos\Support\ShiftReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Cash shifts: the open shift per branch with its live expected cash, paid in/out, close with a
 * count, and the history with expected vs counted (cash_shift.operate / cash_shift.report).
 */
final class CashShiftController
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $branches = Access::visibleBranches($user)->filter(fn (Branch $b) => PosAccess::allows($user, 'cash_shift.operate', $b->id) || PosAccess::allows($user, 'cash_shift.report', $b->id))->values();
        abort_if($branches->isEmpty(), 403);
        $branch = $branches->firstWhere('public_id', $request->query('branch')) ?? $branches->first();
        $open = CashShift::query()->where('branch_id', $branch->id)->where('status', 'open')->with(['opener', 'movements'])->first();
        $money = fn (int $minor) => Money::ofMinor($minor, (string) (Tenancy::current()->currency ?? 'QAR'));
        $present = fn (CashShift $s) => [
            'id' => $s->public_id,
            'status' => $s->status,
            'opened_at' => $s->opened_at->toIso8601ZuluString(),
            'closed_at' => $s->closed_at?->toIso8601ZuluString(),
            'opened_by' => $s->opener?->name,
            'closed_by' => $s->closer?->name,
            'report' => array_map(fn ($v) => is_int($v) ? $money($v) : $v, ShiftReport::for($s)),
            'sales_count' => ShiftReport::for($s)['sales_count'],
        ];

        return Inertia::render('CashShifts/Index', [
            'branch' => ['id' => $branch->public_id, 'name' => $branch->getTranslations('name'), 'timezone' => $branch->timezone],
            'branches' => $branches->map(fn (Branch $b) => ['id' => $b->public_id, 'name' => $b->getTranslations('name')])->values(),
            'open' => $open === null ? null : $present($open) + [
                'movements' => $open->movements->map(fn (CashMovement $m) => ['type' => $m->type, 'amount' => $money($m->amount), 'reason' => $m->reason, 'at' => $m->created_at->toIso8601ZuluString()])->values(),
            ],
            'history' => PosAccess::allows($user, 'cash_shift.report', $branch->id)
                ? CashShift::query()->where('branch_id', $branch->id)->where('status', 'closed')->with(['opener', 'closer'])->latest('closed_at')->limit(30)->get()->map($present)->values()
                : [],
            'can' => ['operate' => PosAccess::allows($user, 'cash_shift.operate', $branch->id), 'report' => PosAccess::allows($user, 'cash_shift.report', $branch->id)],
            'currency' => Tenancy::current()->currency ?? 'QAR',
        ]);
    }

    public function open(Request $request, CashShifts $shifts): RedirectResponse
    {
        $data = $request->validate(['branch' => ['required', 'string', 'size:26'], 'opening_float' => ['required', 'integer', 'min:0', 'max:100000000'], 'notes' => ['nullable', 'string', 'max:500']]);
        $branch = Branch::query()->where('public_id', $data['branch'])->firstOrFail();
        $user = $this->operator($request, $branch->id);
        $shifts->open($branch, $user, (int) $data['opening_float'], $data['notes'] ?? null);

        return back()->with('success', __('ui.shifts.opened'));
    }

    public function move(Request $request, CashShift $shift, CashShifts $shifts): RedirectResponse
    {
        $user = $this->operator($request, $shift->branch_id);
        $data = $request->validate(['type' => ['required', Rule::in(['paid_in', 'paid_out'])], 'amount' => ['required', 'integer', 'min:1'], 'reason' => ['required', 'string', 'max:190']]);
        $shifts->move($shift, $user, $data['type'], (int) $data['amount'], $data['reason']);

        return back()->with('success', __('ui.shifts.moved'));
    }

    public function close(Request $request, CashShift $shift, CashShifts $shifts): RedirectResponse
    {
        $user = $this->operator($request, $shift->branch_id);
        $data = $request->validate(['counted_cash' => ['required', 'integer', 'min:0', 'max:100000000'], 'notes' => ['nullable', 'string', 'max:500']]);
        $shifts->close($shift, $user, (int) $data['counted_cash'], $data['notes'] ?? null);

        return back()->with('success', __('ui.shifts.closed'));
    }

    /** Live report of one shift (JSON). */
    public function report(Request $request, CashShift $shift): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! PosAccess::allows($user, 'cash_shift.report', $shift->branch_id) && ! PosAccess::allows($user, 'cash_shift.operate', $shift->branch_id)) {
            throw new AppException(ErrorCode::NotFound);
        }

        return ApiResponse::success(ShiftReport::for($shift));
    }

    private function operator(Request $request, int $branchId): User
    {
        /** @var User $user */
        $user = $request->user();
        PosAccess::authorize($user, 'cash_shift.operate', $branchId);

        return $user;
    }
}
