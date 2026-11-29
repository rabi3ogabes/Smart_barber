<?php

namespace App\Modules\Commission\Http\Controllers\Web;

use App\Core\Authorization\Access;
use App\Core\Authorization\PermissionCatalog as P;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Core\Settings\Settings;
use App\Core\Tenancy\Tenancy;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceCategory;
use App\Modules\Commission\Actions\Statements;
use App\Modules\Commission\Models\CommissionDeduction;
use App\Modules\Commission\Models\CommissionRule;
use App\Modules\Commission\Models\CommissionStatement;
use App\Modules\Commission\Support\CommissionPresenter as Present;
use App\Modules\Commission\Support\StatementDocuments;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\ProductCategory;
use App\Modules\Staff\Models\Barber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Commissions in the dashboard (ADR-018): statements (`commission.view`; a barber only their own),
 * generating, deductions and approval (`commission.statement.approve`), rules
 * (`commission.rules.manage`), and the PDF and payroll CSV.
 */
final class CommissionController
{
    public function page(Request $request): Response
    {
        $user = $this->user($request);
        $own = $this->ownBarberId($user);
        $visible = $this->visibleBarberIds($user);
        $statements = CommissionStatement::query()->with('barber')->when($own !== null, fn ($q) => $q->where('barber_id', $own))
            ->when($visible !== null, fn ($q) => $q->whereIn('barber_id', $visible))
            ->latest('period_start')->latest('id')->limit(200)->get();

        return Inertia::render('Commissions/Index', [
            'statements' => $statements->map(fn (CommissionStatement $s) => Present::statement($s))->values(),
            'barbers' => $own !== null ? [] : Barber::query()->when($visible !== null, fn ($q) => $q->whereIn('id', $visible))->orderBy('sort_order')->orderBy('id')->get()->map(fn (Barber $b) => ['id' => $b->public_id, 'name' => $b->getTranslations('display_name')])->values(),
            'can' => [
                'approve' => Access::scope($user, 'commission.statement.approve') !== null,
                'rules' => Access::scope($user, 'commission.rules.manage') !== null,
            ],
            'own' => $own !== null,
        ]);
    }

    public function show(Request $request, string $statement): JsonResponse
    {
        return ApiResponse::success(Present::statement($this->find($request, $statement), true));
    }

    public function generate(Request $request, Statements $statements): JsonResponse
    {
        $data = $request->validate(['barber' => ['required', 'string', 'size:26'], 'from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d']]);
        $visible = $this->visibleBarberIds($this->user($request));
        $barber = Barber::query()->where('public_id', $data['barber'])->when($visible !== null, fn ($q) => $q->whereIn('id', $visible))->first()
            ?? throw new AppException(ErrorCode::NotFound);

        return ApiResponse::success(Present::statement($statements->generate($barber, $data['from'], $data['to'])->load('barber'), true), status: 201);
    }

    public function deduct(Request $request, Statements $statements, string $statement): JsonResponse
    {
        $data = $request->validate(['amount' => ['required', 'integer', 'between:1,100000000'], 'reason' => ['required', 'string', 'min:3', 'max:190']]);
        $s = $this->find($request, $statement);
        $statements->addDeduction($s, (int) $data['amount'], $data['reason'], $this->user($request));

        return ApiResponse::success(Present::statement($s->fresh() ?? $s, true), status: 201);
    }

    public function removeDeduction(Request $request, Statements $statements, int $deduction): JsonResponse
    {
        $d = CommissionDeduction::query()->find($deduction) ?? throw new AppException(ErrorCode::NotFound);
        $statements->removeDeduction($d);

        return ApiResponse::success(Present::statement(CommissionStatement::query()->findOrFail($d->statement_id), true));
    }

    public function approve(Request $request, Statements $statements, string $statement): JsonResponse
    {
        return ApiResponse::success(Present::statement($statements->approve($this->find($request, $statement), $this->user($request)), true));
    }

    public function pdf(Request $request, StatementDocuments $docs, string $statement): HttpResponse
    {
        $s = $this->find($request, $statement);

        return response($docs->pdf($s), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="commission-'.$s->period_start->format('Y-m-d').'-'.$s->public_id.'.pdf"']);
    }

    /** Payroll CSV: one row per statement whose period starts in the range (default: this month). */
    public function export(Request $request, StatementDocuments $docs): StreamedResponse
    {
        $data = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'], 'approved_only' => ['nullable', 'boolean']]);
        $month = now((Tenancy::current()->timezone ?? null) ?: 'Asia/Qatar');

        return $docs->payrollCsv($data['from'] ?? $month->startOfMonth()->toDateString(), $data['to'] ?? $month->endOfMonth()->toDateString(), (bool) ($data['approved_only'] ?? true));
    }

    public function rules(Request $request): Response
    {
        return Inertia::render('Commissions/Rules', [
            'rules' => CommissionRule::query()->with('barber')->orderBy('applies_to')->orderBy('id')->get()
                ->sortBy(fn (CommissionRule $r) => [$r->applies_to, $r->level()])->map(fn (CommissionRule $r) => Present::rule($r))->values(),
            'barbers' => Barber::query()->orderBy('sort_order')->orderBy('id')->get()->map(fn (Barber $b) => ['id' => $b->public_id, 'name' => $b->getTranslations('display_name')])->values(),
            'targets' => [
                'service' => Service::query()->orderBy('id')->get()->map(fn ($s) => ['id' => $s->public_id, 'name' => $s->getTranslations('name')])->values(),
                'service_category' => ServiceCategory::query()->orderBy('id')->get()->map(fn ($c) => ['id' => $c->public_id, 'name' => $c->getTranslations('name')])->values(),
                'product' => Product::query()->orderBy('id')->get()->map(fn ($p) => ['id' => $p->public_id, 'name' => $p->getTranslations('name')])->values(),
                'product_category' => ProductCategory::query()->orderBy('id')->get()->map(fn ($c) => ['id' => $c->public_id, 'name' => $c->getTranslations('name')])->values(),
            ],
            'currency' => (string) (Tenancy::current()->currency ?? 'QAR'),
            'tipsShareBp' => (int) Settings::get(Tenancy::current() ?? abort(404), 'commission.tips_share_bp', 10000),
        ]);
    }

    public function saveRule(Request $request, ?string $rule = null): JsonResponse
    {
        $data = $request->validate([
            'barber' => ['nullable', 'string', 'size:26'],
            'applies_to' => ['required', Rule::in(['service', 'product'])],
            'target_type' => ['nullable', Rule::in(['service', 'product', 'service_category', 'product_category'])],
            'target' => ['nullable', 'required_with:target_type', 'string', 'size:26'],
            'calc' => ['required', Rule::in(['percent', 'fixed'])],
            'value' => ['required', 'integer', 'min:0', 'max:100000000'],
            'tiers' => ['nullable', 'array', 'max:10'], 'tiers.*.from_amount' => ['required', 'integer', 'min:1'], 'tiers.*.value' => ['required', 'integer', 'min:0', 'max:100000000'],
            'effective_from' => ['required', 'date_format:Y-m-d'], 'effective_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:effective_from'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        /** @var list<array{from_amount: int, value: int}> $tiers */
        $tiers = array_map(fn (array $t) => ['from_amount' => (int) $t['from_amount'], 'value' => (int) $t['value']], $data['tiers'] ?? []);
        usort($tiers, fn (array $a, array $b) => $a['from_amount'] <=> $b['from_amount']);
        if (isset($data['target_type']) && ! in_array($data['target_type'], CommissionRule::TARGETS[$data['applies_to']], true)
            || $data['calc'] === 'percent' && ($data['value'] > 10000 || max(array_column($tiers, 'value') ?: [0]) > 10000)) {
            throw new AppException(ErrorCode::CommissionRuleInvalid);
        }
        $targetId = isset($data['target_type']) ? match ($data['target_type']) {
            'service' => Service::query()->where('public_id', $data['target'])->value('id'),
            'product' => Product::query()->where('public_id', $data['target'])->value('id'),
            'service_category' => ServiceCategory::query()->where('public_id', $data['target'])->value('id'),
            'product_category' => ProductCategory::query()->where('public_id', $data['target'])->value('id'),
        } : null;
        if (isset($data['target_type']) && $targetId === null) {
            throw new AppException(ErrorCode::CommissionRuleInvalid);
        }
        $barberId = isset($data['barber']) ? (Barber::query()->where('public_id', $data['barber'])->value('id') ?? throw new AppException(ErrorCode::CommissionRuleInvalid)) : null;

        $r = $rule === null ? new CommissionRule(['created_by' => $this->user($request)->id]) : (CommissionRule::query()->where('public_id', $rule)->first() ?? throw new AppException(ErrorCode::NotFound));
        $r->fill([
            'barber_id' => $barberId, 'applies_to' => $data['applies_to'], 'target_type' => $data['target_type'] ?? null, 'target_id' => $targetId,
            'calc' => $data['calc'], 'value' => (int) $data['value'],
            'tiers' => $tiers !== [] ? $tiers : null,
            'effective_from' => $data['effective_from'], 'effective_to' => $data['effective_to'] ?? null, 'is_active' => (bool) ($data['is_active'] ?? true),
        ])->save();

        return ApiResponse::success(Present::rule($r->load('barber')), status: $rule === null ? 201 : 200);
    }

    public function tipsShare(Request $request): JsonResponse
    {
        $data = $request->validate(['tips_share_bp' => ['required', 'integer', 'between:0,10000']]);
        Settings::set(Tenancy::current() ?? abort(404), 'commission.tips_share_bp', (int) $data['tips_share_bp']);

        return ApiResponse::success(['tips_share_bp' => (int) $data['tips_share_bp']]);
    }

    /** A statement the user may see: approvers any, barbers ("own") only theirs; otherwise 404. */
    private function find(Request $request, string $id): CommissionStatement
    {
        $user = $this->user($request);
        abort_unless(Access::scope($user, 'commission.view') !== null, 403);
        $own = $this->ownBarberId($user);
        $visible = $this->visibleBarberIds($user);
        $s = CommissionStatement::query()->with('barber')->where('public_id', $id)->when($own !== null, fn ($q) => $q->where('barber_id', $own))
            ->when($visible !== null, fn ($q) => $q->whereIn('barber_id', $visible))->first();

        return $s ?? throw new AppException(ErrorCode::NotFound);
    }

    /**
     * Barbers whose statements a branch-scoped user may see: those working in the user's branches
     * (null = every barber).
     *
     * @return list<int>|null
     */
    private function visibleBarberIds(User $user): ?array
    {
        if (Access::scope($user, 'commission.view') !== P::SCOPE_BRANCH) {
            return null;
        }
        $branches = Access::branchIds($user, Tenancy::membership(), 'commission.view') ?? [];

        return array_map('intval', Barber::query()->whereHas('branches', fn ($q) => $q->whereIn('branches.id', $branches))->pluck('id')->all());
    }

    /** The barber id when the user's commission scope is "own" (and -1 if they have no barber profile). */
    private function ownBarberId(User $user): ?int
    {
        return Access::scope($user, 'commission.view') === P::SCOPE_OWN ? (int) (Barber::query()->where('user_id', $user->id)->value('id') ?? -1) : null;
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
