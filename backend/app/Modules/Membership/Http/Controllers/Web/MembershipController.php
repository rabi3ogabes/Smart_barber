<?php

namespace App\Modules\Membership\Http\Controllers\Web;

use App\Core\Authorization\Access;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Core\Money\Money;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Tenancy;
use App\Modules\Catalog\Models\Service;
use App\Modules\Customer\Models\Customer;
use App\Modules\Membership\Actions\ManageMembership;
use App\Modules\Membership\Actions\SavePlan;
use App\Modules\Membership\Actions\SellAtPos;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Membership\Models\MembershipCharge;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Models\MembershipPlanService;
use App\Modules\Membership\Support\MembershipSummary;
use App\Modules\Pos\Actions\OpenOrder;
use App\Modules\Pos\Support\PosAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard memberships: the plan builder, the members table, a member's detail with its usage
 * timeline and charges, pause / resume / cancel, and selling or renewing (which opens a POS sale —
 * money is only ever taken at checkout).
 */
final class MembershipController
{
    public function index(Request $request): Response
    {
        $user = $this->user($request);
        $currency = $this->currency();
        $status = (string) $request->query('status', 'live');
        $search = trim((string) $request->query('q', ''));
        $plans = MembershipPlan::query()->with('services')->orderByDesc('is_active')->orderBy('price')->get();
        $canContact = Access::scope($user, 'customer.contact.view') !== null;

        $members = CustomerMembership::query()
            ->when($status === 'live', fn ($q) => $q->whereIn('status', [CustomerMembership::ACTIVE, CustomerMembership::PAUSED]))
            ->when($status === 'due', fn ($q) => $q->where('status', CustomerMembership::ACTIVE)->where('renew_at', '<=', now()->addDays(7)->toDateString())->whereNull('cancelled_at'))
            ->when(in_array($status, [CustomerMembership::PAUSED, CustomerMembership::CANCELLED, CustomerMembership::EXPIRED], true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->whereIn('customer_id', Customer::query()
                ->where(fn ($c) => $c->where('name', 'like', '%'.$search.'%')->orWhere('phone', 'like', '%'.preg_replace('/\D/', '', $search).'%'))->select('id')))
            ->orderBy('renew_at')->orderBy('id')->paginate(25)->withQueryString();
        $customers = Customer::withTrashed()->whereIn('id', collect($members->items())->pluck('customer_id'))->get()->keyBy('id');
        $byId = $plans->keyBy('id');
        $live = CustomerMembership::query()->whereIn('status', [CustomerMembership::ACTIVE, CustomerMembership::PAUSED])->get(['plan_id', 'price_snapshot', 'status']);

        return Inertia::render('Memberships/Index', [
            'plans' => $plans->map(fn (MembershipPlan $p) => [
                'id' => $p->public_id,
                'name' => $p->getTranslations('name'),
                'description' => $p->getTranslations('description'),
                'price' => $p->priceIn($currency),
                'period' => $p->period,
                'extras_discount_bp' => $p->extras_discount_bp,
                'max_uses_per_day' => $p->max_uses_per_day,
                'max_pauses_per_term' => $p->max_pauses_per_term,
                'max_pause_days' => $p->max_pause_days,
                'branch_ids' => $p->branch_ids ?? [],
                'is_active' => $p->is_active,
                'members' => $live->where('plan_id', $p->id)->count(),
                'services' => $p->services->map(fn (MembershipPlanService $s) => ['service_id' => $s->service_id, 'quantity' => $s->quantity, 'fair_use_cap' => $s->fair_use_cap])->values(),
            ])->values(),
            'members' => [
                'data' => collect($members->items())->map(function (CustomerMembership $cm) use ($customers, $byId, $canContact) {
                    $c = $customers->get($cm->customer_id);
                    $p = $byId->get($cm->plan_id);

                    return [
                        'id' => $cm->public_id,
                        'customer' => $c === null ? null : ['id' => $c->public_id, 'name' => $c->name, 'phone' => $canContact ? $c->phone : $c->maskedPhone()],
                        'plan' => $p === null ? null : ['id' => $p->public_id, 'name' => $p->getTranslations('name')],
                        'status' => $cm->status,
                        'ends_on' => $cm->ends_on->toDateString(),
                        'renew_at' => $cm->renew_at->toDateString(),
                        'cancelling' => $cm->cancelled_at !== null && $cm->isLive(),
                        'price' => Money::ofMinor($cm->price_snapshot, $cm->currency),
                    ];
                })->values(),
                'links' => ['prev' => $members->previousPageUrl(), 'next' => $members->nextPageUrl()],
                'total' => $members->total(),
            ],
            'stats' => [
                'active' => $live->where('status', CustomerMembership::ACTIVE)->count(),
                'paused' => $live->where('status', CustomerMembership::PAUSED)->count(),
                'due_7d' => CustomerMembership::query()->where('status', CustomerMembership::ACTIVE)->whereNull('cancelled_at')->where('renew_at', '<=', now()->addDays(7)->toDateString())->count(),
                // Monthly-equivalent value of live memberships, from their price snapshots (real data only).
                'monthly_value' => Money::ofMinor((int) $live->sum(fn ($m) => intdiv($m->price_snapshot, MembershipPlan::PERIODS[$byId->get($m->plan_id)->period ?? 'monthly'] ?? 1)), $currency),
            ],
            'services' => Service::query()->orderBy('id')->get()->map(fn (Service $s) => ['id' => $s->id, 'name' => $s->getTranslations('name')])->values(),
            'branches' => Branch::query()->orderBy('sort_order')->orderBy('id')->get()->map(fn (Branch $b) => ['id' => $b->id, 'public_id' => $b->public_id, 'name' => $b->getTranslations('name')])->values(),
            'filters' => ['status' => $status, 'q' => $search],
            'currency' => $currency,
            'can' => [
                'manage' => Access::scope($user, 'membership.manage') !== null,
                'sell' => Access::scope($user, 'membership.sell') !== null,
                'pause_cancel' => Access::scope($user, 'membership.pause_cancel') !== null,
            ],
        ]);
    }

    public function store(Request $request, SavePlan $save): RedirectResponse
    {
        $this->authorizeScope($request, 'membership.manage');
        $save(null, $this->data($request));

        return back()->with('success', __('ui.memberships.saved'));
    }

    public function update(Request $request, MembershipPlan $plan, SavePlan $save): RedirectResponse
    {
        $this->authorizeScope($request, 'membership.manage');
        $save($plan, $this->data($request));

        return back()->with('success', __('ui.memberships.saved'));
    }

    public function show(Request $request, CustomerMembership $membership): JsonResponse
    {
        $this->authorizeScope($request, 'membership.view');
        $customer = Customer::withTrashed()->find($membership->customer_id);

        return ApiResponse::success(MembershipSummary::present($membership) + [
            'customer' => $customer === null ? null : ['id' => $customer->public_id, 'name' => $customer->name],
            'timeline' => MembershipSummary::timeline($membership),
            'charges' => MembershipCharge::query()->where('customer_membership_id', $membership->id)->orderByDesc('period_start')->limit(24)->get()
                ->map(fn (MembershipCharge $c) => ['kind' => $c->kind, 'status' => $c->status, 'period_start' => $c->period_start->toDateString(), 'period_end' => $c->period_end->toDateString()])->values()->all(),
        ]);
    }

    public function pause(Request $request, CustomerMembership $membership, ManageMembership $manage): JsonResponse
    {
        $this->authorizeScope($request, 'membership.pause_cancel');
        $data = $request->validate(['days' => ['required', 'integer', 'min:1', 'max:365']]);

        return ApiResponse::success(MembershipSummary::present($manage->pause($membership, (int) $data['days'])));
    }

    public function resume(Request $request, CustomerMembership $membership, ManageMembership $manage): JsonResponse
    {
        $this->authorizeScope($request, 'membership.pause_cancel');

        return ApiResponse::success(MembershipSummary::present($manage->resume($membership)));
    }

    public function cancel(Request $request, CustomerMembership $membership, ManageMembership $manage): JsonResponse
    {
        $this->authorizeScope($request, 'membership.pause_cancel');
        $data = $request->validate(['at_period_end' => ['required', 'boolean']]);

        return ApiResponse::success(MembershipSummary::present($manage->cancel($membership, (bool) $data['at_period_end'])));
    }

    /** Sell a plan to a customer, or renew a membership: opens a POS sale with the line on it. */
    public function sell(Request $request, OpenOrder $open, SellAtPos $sell): JsonResponse
    {
        $user = $this->user($request);
        $data = $request->validate([
            'branch' => ['required', 'string', 'size:26'],
            'customer' => ['required_without:membership', 'nullable', 'string', 'size:26'],
            'plan' => ['required_without:membership', 'nullable', 'string', 'size:26'],
            'membership' => ['nullable', 'string', 'size:26'],
        ]);
        $branch = Branch::query()->where('public_id', $data['branch'])->first() ?? throw new AppException(ErrorCode::NotFound);
        PosAccess::authorize($user, 'pos.access', $branch->id);
        PosAccess::authorize($user, 'membership.sell', $branch->id);
        $cm = isset($data['membership']) ? (CustomerMembership::query()->where('public_id', $data['membership'])->first() ?? throw new AppException(ErrorCode::NotFound)) : null;
        $customer = $cm !== null ? Customer::query()->findOrFail($cm->customer_id) : (Customer::query()->where('public_id', (string) $data['customer'])->first() ?? throw new AppException(ErrorCode::NotFound));
        $plan = $cm === null ? (MembershipPlan::query()->where('public_id', (string) $data['plan'])->first() ?? throw new AppException(ErrorCode::MembershipPlanInvalid)) : null;

        $order = $open($branch, $user, $customer);
        $cm !== null ? $sell->renewal($order, $cm) : $sell->plan($order, $plan);

        return ApiResponse::success(['order' => $order->public_id, 'pos_url' => '/pos?order='.$order->public_id], status: 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function data(Request $request): array
    {
        $tenant = fn (string $table) => Rule::exists($table, 'id')->where('salon_id', Tenancy::id());
        $d = $request->validate([
            'name.ar' => ['required', 'string', 'max:80'],
            'name.en' => ['required', 'string', 'max:80'],
            'description.ar' => ['nullable', 'string', 'max:300'],
            'description.en' => ['nullable', 'string', 'max:300'],
            'price' => ['required', 'numeric', 'min:0.001', 'max:1000000', 'decimal:0,3'],
            'period' => ['required', Rule::in(array_keys(MembershipPlan::PERIODS))],
            'extras_discount_bp' => ['required', 'integer', 'between:0,10000'],
            'max_uses_per_day' => ['required', 'integer', 'between:1,10'],
            'max_pauses_per_term' => ['required', 'integer', 'between:0,12'],
            'max_pause_days' => ['required', 'integer', 'between:1,90'],
            'branch_ids' => ['array'],
            'branch_ids.*' => ['integer', $tenant('branches')],
            'is_active' => ['required', 'boolean'],
            'services' => ['required', 'array', 'min:1', 'max:30'],
            'services.*.service_id' => ['required', 'integer', $tenant('services')],
            'services.*.quantity' => ['nullable', 'integer', 'between:1,100'],
            'services.*.fair_use_cap' => ['nullable', 'integer', 'between:1,200'],
        ]);

        return [
            'name' => $d['name'],
            'description' => array_filter($d['description'] ?? []) ?: null,
            'price' => Money::ofMajor((string) $d['price'], $this->currency())->minor(),
            'period' => $d['period'],
            'extras_discount_bp' => (int) $d['extras_discount_bp'],
            'max_uses_per_day' => (int) $d['max_uses_per_day'],
            'max_pauses_per_term' => (int) $d['max_pauses_per_term'],
            'max_pause_days' => (int) $d['max_pause_days'],
            'branch_ids' => array_values(array_map('intval', $d['branch_ids'] ?? [])),
            'is_active' => (bool) $d['is_active'],
            'services' => array_map(fn (array $s) => [
                'service_id' => (int) $s['service_id'],
                'quantity' => isset($s['quantity']) ? (int) $s['quantity'] : null,
                'fair_use_cap' => isset($s['fair_use_cap']) ? (int) $s['fair_use_cap'] : null,
            ], array_values($d['services'])),
        ];
    }

    private function currency(): string
    {
        return (string) (Tenancy::current()->currency ?? 'QAR');
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        return $user instanceof User ? $user : throw new AppException(ErrorCode::Unauthenticated);
    }

    private function authorizeScope(Request $request, string $permission): void
    {
        abort_if(Access::scope($this->user($request), $permission) === null, 403);
    }
}
