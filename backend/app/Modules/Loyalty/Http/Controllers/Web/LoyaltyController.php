<?php

namespace App\Modules\Loyalty\Http\Controllers\Web;

use App\Core\Authorization\Access;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Core\Money\Money;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Tenancy;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceAddon;
use App\Modules\Customer\Models\Customer;
use App\Modules\Loyalty\Actions\AdjustBalance;
use App\Modules\Loyalty\Actions\SaveProgram;
use App\Modules\Loyalty\Models\LoyaltyAccount;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Loyalty\Models\LoyaltyReward;
use App\Modules\Loyalty\Models\LoyaltyTransaction;
use App\Modules\Loyalty\Support\LoyaltySummary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard loyalty: the program builder, members and their balances, a member's history and manual
 * adjustments (`loyalty.adjust`, with a reason). Figures are ledger-derived; amounts are Money.
 */
final class LoyaltyController
{
    public function index(Request $request): Response
    {
        $user = $this->user($request);
        $currency = $this->currency();
        $search = trim((string) $request->query('q', ''));
        $programs = LoyaltyProgram::query()->orderByDesc('is_active')->orderBy('id')->get();
        $canContact = Access::scope($user, 'customer.contact.view') !== null;

        $accounts = LoyaltyAccount::query()
            ->whereIn('program_id', $programs->pluck('id'))
            ->where(fn ($q) => $q->where('points_balance', '!=', 0)->orWhere('punches', '!=', 0)
                ->orWhereIn('customer_id', LoyaltyReward::query()->where('status', 'available')->select('customer_id')))
            ->when($search !== '', fn ($q) => $q->whereIn('customer_id', Customer::query()
                ->where(fn ($c) => $c->where('name', 'like', '%'.$search.'%')->orWhere('phone', 'like', '%'.preg_replace('/\D/', '', $search).'%'))->select('id')))
            ->orderByDesc('updated_at')->paginate(25)->withQueryString();
        $customers = Customer::withTrashed()->whereIn('id', collect($accounts->items())->pluck('customer_id'))->get()->keyBy('id');
        $ready = LoyaltyReward::query()->where('status', 'available')->whereIn('customer_id', $customers->keys())->get()->groupBy(fn (LoyaltyReward $r) => $r->program_id.'-'.$r->customer_id);
        $byId = $programs->keyBy('id');

        return Inertia::render('Loyalty/Index', [
            'programs' => $programs->map(fn (LoyaltyProgram $p) => $this->program($p))->values(),
            'accounts' => [
                'data' => collect($accounts->items())->map(function (LoyaltyAccount $a) use ($customers, $ready, $byId, $canContact) {
                    $c = $customers->get($a->customer_id);
                    $p = $byId->get($a->program_id);

                    return [
                        'customer' => $c === null ? null : ['id' => $c->public_id, 'name' => $c->name, 'phone' => $canContact ? $c->phone : $c->maskedPhone()],
                        'program' => $p?->public_id,
                        'points' => $a->points_balance,
                        'punches' => max(0, $a->punches),
                        'rewards_ready' => ($ready->get($a->program_id.'-'.$a->customer_id) ?? collect())->count(),
                        'updated_at' => $a->updated_at?->toIso8601ZuluString(),
                    ];
                })->values(),
                'links' => ['prev' => $accounts->previousPageUrl(), 'next' => $accounts->nextPageUrl()],
                'total' => $accounts->total(),
            ],
            'stats' => [
                'members' => LoyaltyAccount::query()->whereIn('program_id', $programs->pluck('id'))->count(),
                'points_outstanding' => (int) LoyaltyAccount::query()->whereIn('program_id', $programs->where('type', LoyaltyProgram::POINTS)->pluck('id'))->where('points_balance', '>', 0)->sum('points_balance'),
                'rewards_ready' => LoyaltyReward::query()->where('status', 'available')->count(),
                'redeemed_30d' => LoyaltyTransaction::query()->where('type', 'redeem')->where('source_type', 'pos_order_discount')->where('created_at', '>=', now()->subDays(30))->count(),
            ],
            'services' => Service::query()->orderBy('id')->get()->map(fn (Service $s) => ['id' => $s->id, 'name' => $s->getTranslations('name')])->values(),
            'addons' => ServiceAddon::query()->orderBy('id')->get()->map(fn (ServiceAddon $s) => ['id' => $s->id, 'name' => $s->getTranslations('name')])->values(),
            'branches' => Branch::query()->orderBy('sort_order')->orderBy('id')->get()->map(fn (Branch $b) => ['id' => $b->id, 'name' => $b->getTranslations('name')])->values(),
            'filters' => ['q' => $search],
            'currency' => $currency,
            'can' => [
                'manage' => Access::scope($user, 'loyalty.manage') !== null,
                'adjust' => Access::scope($user, 'loyalty.adjust') !== null,
            ],
        ]);
    }

    public function store(Request $request, SaveProgram $save): RedirectResponse
    {
        $this->authorizeManage($request);
        $save(null, $this->data($request));

        return back()->with('success', __('ui.loyalty.saved'));
    }

    public function update(Request $request, LoyaltyProgram $program, SaveProgram $save): RedirectResponse
    {
        $this->authorizeManage($request);
        $save($program, $this->data($request));

        return back()->with('success', __('ui.loyalty.saved'));
    }

    public function customer(Request $request, string $customer): JsonResponse
    {
        abort_if(Access::scope($this->user($request), 'loyalty.view') === null, 403);
        $model = Customer::query()->where('public_id', $customer)->first() ?? throw new AppException(ErrorCode::NotFound);
        $programs = LoyaltyProgram::query()->orderBy('id')->get();

        return ApiResponse::success([
            'customer' => ['id' => $model->public_id, 'name' => $model->name],
            'programs' => LoyaltySummary::for($model->id, $programs, $this->currency(), historyLimit: 50),
        ]);
    }

    public function adjust(Request $request, string $customer, AdjustBalance $adjust): JsonResponse
    {
        $user = $this->user($request);
        abort_if(Access::scope($user, 'loyalty.adjust') === null, 403);
        $model = Customer::query()->where('public_id', $customer)->first() ?? throw new AppException(ErrorCode::NotFound);
        $data = $request->validate([
            'program' => ['required', 'string', 'size:26'],
            'points' => ['nullable', 'integer', 'between:-1000000,1000000'],
            'punches' => ['nullable', 'integer', 'between:-50,50'],
            'reason' => ['required', 'string', 'min:3', 'max:190'],
        ]);
        $program = LoyaltyProgram::query()->where('public_id', $data['program'])->first() ?? throw new AppException(ErrorCode::NotFound);
        $tx = $adjust($program, $model, $user, (int) ($data['points'] ?? 0), (int) ($data['punches'] ?? 0), $data['reason']);

        return ApiResponse::success(LoyaltySummary::row($tx), status: 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function program(LoyaltyProgram $p): array
    {
        return [
            'id' => $p->public_id,
            'type' => $p->type,
            'name' => $p->getTranslations('name'),
            'is_active' => $p->is_active,
            'starts_at' => $p->starts_at?->toDateString(),
            'ends_at' => $p->ends_at?->toDateString(),
            'rules' => $p->rules,
            'branch_ids' => $p->branch_ids ?? [],
            'locked' => LoyaltyTransaction::query()->where('program_id', $p->id)->exists(),
        ];
    }

    /**
     * @return array{type: string, name: array<string, string>, is_active: bool, starts_at: string|null, ends_at: string|null, rules: array<string, mixed>, branch_ids: list<int>}
     */
    private function data(Request $request): array
    {
        $d = $request->validate([
            'type' => ['required', Rule::in([LoyaltyProgram::PUNCH_CARD, LoyaltyProgram::POINTS])],
            'name.ar' => ['required', 'string', 'max:80'],
            'name.en' => ['required', 'string', 'max:80'],
            'is_active' => ['required', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'branch_ids' => ['array'],
            'branch_ids.*' => ['integer', Rule::exists('branches', 'id')->where('salon_id', Tenancy::id())],
            'rules' => ['required', 'array'],
            'rules.required_count' => ['nullable', 'integer'],
            'rules.eligible_service_ids' => ['array'],
            'rules.eligible_service_ids.*' => ['integer', Rule::exists('services', 'id')->where('salon_id', Tenancy::id())],
            'rules.reward_type' => ['nullable', 'string'],
            'rules.reward_service_id' => ['nullable', 'integer', Rule::exists('services', 'id')->where('salon_id', Tenancy::id())],
            'rules.reward_addon_id' => ['nullable', 'integer', Rule::exists('service_addons', 'id')->where('salon_id', Tenancy::id())],
            'rules.reward_discount_bp' => ['nullable', 'integer'],
            'rules.min_spend' => ['nullable', 'numeric', 'min:0', 'max:100000', 'decimal:0,3'],
            'rules.expiry_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'rules.earn_per_unit' => ['nullable', 'integer'],
            'rules.point_value' => ['nullable', 'numeric', 'min:0', 'max:1000', 'decimal:0,3'],
            'rules.min_redeem' => ['nullable', 'integer'],
        ]);
        $currency = $this->currency();
        $rules = $d['rules'];
        $rules['min_spend_amount'] = Money::ofMajor((string) ($rules['min_spend'] ?? '0'), $currency)->minor();
        $rules['point_value'] = Money::ofMajor((string) ($rules['point_value'] ?? '0'), $currency)->minor();
        unset($rules['min_spend']);

        return [
            'type' => $d['type'],
            'name' => $d['name'],
            'is_active' => (bool) $d['is_active'],
            'starts_at' => $d['starts_at'] ?? null,
            'ends_at' => $d['ends_at'] ?? null,
            'rules' => $rules,
            'branch_ids' => array_values(array_map('intval', $d['branch_ids'] ?? [])),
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

    private function authorizeManage(Request $request): void
    {
        abort_if(Access::scope($this->user($request), 'loyalty.manage') === null, 403);
    }
}
