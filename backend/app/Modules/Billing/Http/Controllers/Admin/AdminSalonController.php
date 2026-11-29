<?php

namespace App\Modules\Billing\Http\Controllers\Admin;

use App\Core\Audit\AuditLog;
use App\Core\Audit\AuditLogger;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Features\Feature;
use App\Core\Features\SalonFeature;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\PlatformAdmin;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Billing\Actions\Subscriptions;
use App\Modules\Billing\Actions\SupportAccess;
use App\Modules\Billing\Models\Addon;
use App\Modules\Billing\Models\BillingCredit;
use App\Modules\Billing\Models\Impersonation;
use App\Modules\Billing\Models\PlatformInvoice;
use App\Modules\Billing\Models\SalonSubscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Models\SupportNote;
use App\Modules\Billing\Support\BillingPresenter as Present;
use App\Modules\Billing\Support\Entitlements;
use App\Modules\Billing\Support\FeatureSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Super Admin → Salons (ADR-019): search, detail (subscription, usage, invoices, overrides, notes,
 * support sessions, recent audit), managing the subscription, feature and limit overrides, credit,
 * support notes and support access with a reason. Platform admins only (auth:platform + 2FA).
 */
final class AdminSalonController
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $salons = Salon::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('slug', 'like', "%{$q}%")->orWhere('name->en', 'like', "%{$q}%")->orWhere('name->ar', 'like', "%{$q}%")->orWhere('contact_email', 'like', "%{$q}%")))
            ->when(in_array($status, ['active', 'suspended', 'closed'], true), fn ($w) => $w->where('status', $status))
            ->latest('id')->paginate(25)->withQueryString();
        $subs = SalonSubscription::query()->whereIn('salon_id', $salons->pluck('id'))->with('plan')->orderBy('id')->get()->keyBy('salon_id');

        return Inertia::render('Platform/Salons/Index', [
            'filters' => ['q' => $q, 'status' => $status],
            'salons' => collect($salons->items())->map(fn (Salon $s) => [
                'id' => $s->public_id, 'slug' => $s->slug, 'name' => $s->getTranslations('name'), 'status' => $s->status, 'created_at' => $s->created_at?->toIso8601ZuluString(),
                'plan' => $subs->get($s->id)?->plan?->getTranslations('name'), 'subscription_status' => $subs->get($s->id)?->status,
            ])->values(),
            'pagination' => ['page' => $salons->currentPage(), 'last' => $salons->lastPage(), 'total' => $salons->total()],
        ]);
    }

    public function show(string $salon): Response
    {
        $s = $this->salon($salon);
        $sub = Entitlements::subscription($s->id);
        $features = Tenancy::runAs($s, fn () => SalonFeature::query()->get()->keyBy('feature_key'));

        return Inertia::render('Platform/Salons/Show', [
            'salon' => ['id' => $s->public_id, 'slug' => $s->slug, 'name' => $s->getTranslations('name'), 'status' => $s->status, 'currency' => $s->currency,
                'timezone' => $s->timezone, 'contact_email' => $s->contact_email, 'contact_phone' => $s->contact_phone, 'created_at' => $s->created_at?->toIso8601ZuluString(),
                'branches' => DB::table('branches')->where('salon_id', $s->id)->whereNull('deleted_at')->count(), 'url' => 'http://'.$s->slug.'.'.config('smartbarber.domain').'/'],
            'subscription' => Present::subscription($sub),
            'limitOverrides' => $sub === null ? (object) [] : ((array) json_decode((string) DB::table('salon_subscriptions')->where('id', $sub->id)->value('limit_overrides'), true) ?: (object) []),
            'meters' => Present::meters($s->id),
            'features' => array_map(fn (string $k) => ['key' => $k, 'enabled' => (bool) ($features->get($k)?->enabled ?? false), 'source' => $features->get($k)?->source], Feature::all()),
            'invoices' => PlatformInvoice::query()->where('salon_id', $s->id)->latest('id')->limit(50)->get()->map(fn ($i) => Present::invoice($i))->values(),
            'credit' => Present::money(BillingCredit::balance($s->id), $s->currency),
            'notes' => SupportNote::query()->where('salon_id', $s->id)->with('admin')->latest('id')->limit(50)->get()
                ->map(fn (SupportNote $n) => ['id' => $n->id, 'body' => $n->body, 'admin' => $n->admin?->name, 'at' => $n->created_at?->toIso8601ZuluString()])->values(),
            'impersonations' => Impersonation::query()->where('salon_id', $s->id)->with(['admin', 'user'])->latest('id')->limit(20)->get()
                ->map(fn (Impersonation $i) => ['id' => $i->public_id, 'admin' => $i->admin?->name, 'as' => $i->user?->name, 'reason' => $i->reason,
                    'requested_at' => $i->created_at->toIso8601ZuluString(), 'started_at' => $i->started_at?->toIso8601ZuluString(), 'ended_at' => $i->ended_at?->toIso8601ZuluString()])->values(),
            'audit' => AuditLog::query()->where('salon_id', $s->id)->latest('id')->limit(30)->get(['event', 'actor_type', 'impersonator_id', 'created_at'])
                ->map(fn ($a) => ['event' => $a->event, 'actor' => $a->actor_type, 'impersonated' => $a->impersonator_id !== null, 'at' => $a->created_at?->toIso8601ZuluString()])->values(),
            'plans' => SubscriptionPlan::query()->orderBy('sort_order')->get()->map(fn ($p) => Present::plan($p))->values(),
            'addons' => Addon::query()->orderBy('sort_order')->get()->map(fn ($a) => Present::addon($a))->values(),
        ]);
    }

    public function subscribe(Request $request, string $salon): JsonResponse
    {
        $data = $request->validate(['plan' => ['required', 'string'], 'months' => ['required', 'integer', Rule::in(SubscriptionPlan::PERIODS)], 'trial' => ['boolean']]);
        $s = $this->salon($salon);
        $plan = SubscriptionPlan::query()->where('public_id', $data['plan'])->first() ?? throw new AppException(ErrorCode::BillingPlanInvalid);
        $sub = ($data['trial'] ?? true)
            ? app(Subscriptions::class)->startTrial($s, $plan, (int) $data['months'], $this->admin($request))
            : app(Subscriptions::class)->subscribe($s, $plan, (int) $data['months'], null, $this->admin($request));

        return ApiResponse::success(Present::subscription($sub), status: 201);
    }

    public function change(Request $request, string $salon): JsonResponse
    {
        $data = $request->validate(['plan' => ['required', 'string'], 'months' => ['required', 'integer', Rule::in(SubscriptionPlan::PERIODS)]]);
        $plan = SubscriptionPlan::query()->where('public_id', $data['plan'])->first() ?? throw new AppException(ErrorCode::BillingPlanInvalid);
        $r = app(Subscriptions::class)->changePlan($this->subscription($salon), $plan, (int) $data['months'], $this->admin($request));

        return ApiResponse::success(Present::subscription($r['subscription']));
    }

    public function status(Request $request, string $salon): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])], 'reason' => ['required', 'string', 'min:5', 'max:500']]);

        return ApiResponse::success(Present::subscription(app(Subscriptions::class)->setStatusByAdmin($this->subscription($salon), $data['status'], $data['reason'], $this->admin($request))));
    }

    public function addon(Request $request, string $salon): JsonResponse
    {
        $data = $request->validate(['addon' => ['required', 'string'], 'action' => ['required', Rule::in(['add', 'remove'])]]);
        $addon = Addon::query()->where('public_id', $data['addon'])->first() ?? throw new AppException(ErrorCode::NotFound);
        $sub = $this->subscription($salon);
        $data['action'] === 'add' ? app(Subscriptions::class)->addAddon($sub, $addon, $this->admin($request)) : app(Subscriptions::class)->removeAddon($sub, $addon, $this->admin($request));

        return ApiResponse::success(Present::subscription($sub->refresh()));
    }

    /** Feature overrides (on / off / follow the plan) and per-salon limits (number, unlimited, or the plan's). */
    public function overrides(Request $request, string $salon): JsonResponse
    {
        $data = $request->validate([
            'features' => ['array'], 'features.*' => [Rule::in(['on', 'off', 'plan'])],
            'limits' => ['array'], 'limits.*' => ['nullable'],
        ]);
        $s = $this->salon($salon);
        $old = [];
        Tenancy::runAs($s, function () use ($data, &$old) {
            foreach ((array) ($data['features'] ?? []) as $key => $mode) {
                if (! in_array($key, Feature::all(), true)) {
                    continue;
                }
                $row = SalonFeature::query()->where('feature_key', $key)->first();
                $old[$key] = $row?->source === FeatureSync::OVERRIDE ? ($row->enabled ? 'on' : 'off') : 'plan';
                if ($mode === 'plan') {
                    $row?->forceFill(['source' => 'plan', 'enabled' => false])->save(); // recomputed below
                } else {
                    SalonFeature::query()->updateOrCreate(['feature_key' => $key], ['enabled' => $mode === 'on', 'source' => FeatureSync::OVERRIDE]);
                }
            }
        });
        $sub = Entitlements::subscription($s->id);
        if ($sub !== null && isset($data['limits'])) {
            $limits = [];
            foreach ((array) $data['limits'] as $k => $v) {
                if (! in_array($k, Entitlements::KEYS, true) || $v === 'plan') {
                    continue;
                }
                $limits[$k] = $v === null || $v === '' || $v === 'unlimited' ? null : max(0, (int) $v);
            }
            DB::table('salon_subscriptions')->where('id', $sub->id)->update(['limit_overrides' => $limits === [] ? null : json_encode($limits), 'updated_at' => now()]);
        }
        app(FeatureSync::class)($s->id);
        AuditLogger::record('billing.overrides_set', $s, $old, ['features' => $data['features'] ?? [], 'limits' => $data['limits'] ?? []], $s->id, $this->admin($request));

        return ApiResponse::success(['meters' => Present::meters($s->id), 'features' => Feature::enabledFor($s)]);
    }

    public function credit(Request $request, string $salon): JsonResponse
    {
        $data = $request->validate(['amount' => ['required', 'integer', 'min:1', 'max:100000000'], 'note' => ['required', 'string', 'min:3', 'max:190']]);
        $s = $this->salon($salon);
        $row = BillingCredit::query()->forceCreate(['salon_id' => $s->id, 'amount' => (int) $data['amount'], 'currency' => $s->currency, 'reason' => 'manual', 'note' => $data['note']]);
        AuditLogger::record('billing.credit_granted', $s, new: ['amount' => $row->amount, 'note' => $row->note], salonId: $s->id, actor: $this->admin($request));

        return ApiResponse::success(['credit' => Present::money(BillingCredit::balance($s->id), $s->currency)], status: 201);
    }

    public function note(Request $request, string $salon): JsonResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:5000']]);
        $s = $this->salon($salon);
        $n = SupportNote::query()->forceCreate(['salon_id' => $s->id, 'platform_admin_id' => $this->admin($request)->id, 'body' => $data['body']]);

        return ApiResponse::success(['id' => $n->id, 'body' => $n->body, 'admin' => $this->admin($request)->name, 'at' => $n->created_at?->toIso8601ZuluString()], status: 201);
    }

    public function impersonate(Request $request, string $salon, SupportAccess $access): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:500']]);
        $r = $access->start($this->salon($salon), $this->admin($request), $data['reason'], $request->ip());

        return ApiResponse::success(['redirect_url' => $r['url'], 'expires_in' => SupportAccess::LINK_MINUTES * 60], status: 201);
    }

    private function admin(Request $request): PlatformAdmin
    {
        $a = $request->user('platform');

        return $a instanceof PlatformAdmin ? $a : throw new AppException(ErrorCode::Unauthenticated);
    }

    private function salon(string $id): Salon
    {
        return Salon::query()->where('public_id', $id)->first() ?? throw new AppException(ErrorCode::NotFound);
    }

    private function subscription(string $salon): SalonSubscription
    {
        return Entitlements::subscription($this->salon($salon)->id) ?? throw new AppException(ErrorCode::BillingNoSubscription);
    }
}
