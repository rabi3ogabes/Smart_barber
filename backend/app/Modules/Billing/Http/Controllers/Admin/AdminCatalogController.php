<?php

namespace App\Modules\Billing\Http\Controllers\Admin;

use App\Core\Audit\AuditLogger;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Features\Feature;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\PlatformAdmin;
use App\Modules\Billing\Models\Addon;
use App\Modules\Billing\Models\Coupon;
use App\Modules\Billing\Models\PlanFeature;
use App\Modules\Billing\Models\SalonSubscription;
use App\Modules\Billing\Models\SubscriptionPlan;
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
 * Super Admin → Plans, add-ons, subscriptions and coupons (ADR-019). Editing a plan's price
 * changes what new subscriptions and plan changes pay; running subscriptions keep their price
 * snapshot until they change plan. Editing features or limits re-computes every salon on the plan.
 */
final class AdminCatalogController
{
    public function plans(): Response
    {
        return Inertia::render('Platform/Plans', [
            'plans' => SubscriptionPlan::query()->orderBy('sort_order')->get()->map(fn ($p) => Present::plan($p) + [
                'subscribers' => SalonSubscription::query()->where('plan_id', $p->id)->whereIn('status', SalonSubscription::LIVE)->count(),
            ])->values(),
            'addons' => Addon::query()->orderBy('sort_order')->get()->map(fn ($a) => Present::addon($a))->values(),
            'featureKeys' => Feature::all(),
            'limitKeys' => Entitlements::KEYS,
        ]);
    }

    public function savePlan(Request $request, ?string $plan = null): JsonResponse
    {
        $model = $plan === null ? new SubscriptionPlan : (SubscriptionPlan::query()->where('public_id', $plan)->first() ?? throw new AppException(ErrorCode::NotFound));
        $data = $request->validate([
            'code' => [$plan === null ? 'required' : 'sometimes', 'string', 'regex:/^[a-z0-9_]{2,32}$/', Rule::unique('subscription_plans', 'code')->ignore($model->id)],
            'name.en' => ['required', 'string', 'max:80'], 'name.ar' => ['required', 'string', 'max:80'],
            'description.en' => ['nullable', 'string', 'max:300'], 'description.ar' => ['nullable', 'string', 'max:300'],
            'currency' => ['required', 'string', 'size:3'],
            'prices' => ['required', 'array'], 'prices.*' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'limits' => ['array'], 'limits.*' => ['nullable', 'integer', 'min:0'],
            'features' => ['array'], 'features.*' => [Rule::in(Feature::all())],
            'trial_days' => ['required', 'integer', 'min:0', 'max:90'], 'is_public' => ['boolean'], 'is_active' => ['boolean'], 'sort_order' => ['integer', 'min:0', 'max:999'],
        ]);
        $prices = [];
        foreach (SubscriptionPlan::PERIODS as $m) {
            if (isset($data['prices'][(string) $m])) {
                $prices[(string) $m] = (int) $data['prices'][(string) $m];
            }
        }
        if (! isset($prices['1'])) {
            throw new AppException(ErrorCode::BillingPlanInvalid); // every plan has a monthly price
        }
        $limits = [];
        foreach (Entitlements::KEYS as $k) {
            $limits[$k] = isset($data['limits'][$k]) ? (int) $data['limits'][$k] : null;
        }
        $old = $model->exists ? ['prices' => $model->prices, 'limits' => $model->limits] : [];
        DB::transaction(function () use ($model, $data, $prices, $limits) {
            $model->fill([
                'name' => $data['name'], 'description' => $data['description'] ?? null, 'currency' => strtoupper($data['currency']), 'prices' => $prices,
                'limits' => $limits, 'trial_days' => $data['trial_days'], 'is_public' => $data['is_public'] ?? true, 'is_active' => $data['is_active'] ?? true,
                'sort_order' => $data['sort_order'] ?? 0,
            ]);
            if (! $model->exists) {
                $model->code = $data['code'];
            }
            $model->save();
            if (isset($data['features'])) {
                $keep = array_values(array_unique($data['features']));
                PlanFeature::query()->where('plan_id', $model->id)->whereNotIn('feature_key', $keep)->delete();
                foreach ($keep as $f) {
                    PlanFeature::query()->firstOrCreate(['plan_id' => $model->id, 'feature_key' => $f]);
                }
            }
        });
        AuditLogger::record($plan === null ? 'platform.plan_created' : 'platform.plan_updated', $model, $old, ['prices' => $prices, 'limits' => $limits], null, $this->admin($request));
        $this->resync($model->id);

        return ApiResponse::success(Present::plan($model), status: $plan === null ? 201 : 200);
    }

    public function saveAddon(Request $request, ?string $addon = null): JsonResponse
    {
        $model = $addon === null ? new Addon : (Addon::query()->where('public_id', $addon)->first() ?? throw new AppException(ErrorCode::NotFound));
        $data = $request->validate([
            'code' => [$addon === null ? 'required' : 'sometimes', 'string', 'regex:/^[a-z0-9_]{2,32}$/', Rule::unique('addons', 'code')->ignore($model->id)],
            'feature' => ['required', Rule::in(Feature::all())],
            'name.en' => ['required', 'string', 'max:80'], 'name.ar' => ['required', 'string', 'max:80'], 'currency' => ['required', 'string', 'size:3'],
            'prices' => ['required', 'array'], 'prices.*' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'limits' => ['array'], 'limits.*' => ['nullable', 'integer', 'min:0'], 'is_active' => ['boolean'],
        ]);
        $prices = array_filter(array_map(fn ($v) => $v === null ? null : (int) $v, array_intersect_key((array) $data['prices'], array_flip(array_map('strval', SubscriptionPlan::PERIODS)))), fn ($v) => $v !== null);
        $model->fill(['feature_key' => $data['feature'], 'name' => $data['name'], 'currency' => strtoupper($data['currency']), 'prices' => $prices,
            'limits' => array_map('intval', array_filter((array) ($data['limits'] ?? []), fn ($v) => $v !== null)) ?: null, 'is_active' => $data['is_active'] ?? true]);
        if (! $model->exists) {
            $model->code = $data['code'];
        }
        $model->save();
        AuditLogger::record($addon === null ? 'platform.addon_created' : 'platform.addon_updated', $model, new: ['prices' => $prices], actor: $this->admin($request));

        return ApiResponse::success(Present::addon($model), status: $addon === null ? 201 : 200);
    }

    public function subscriptions(Request $request): Response
    {
        $status = (string) $request->query('status', '');
        $subs = SalonSubscription::query()->with(['plan', 'salon'])->when(in_array($status, ['trialing', 'active', 'past_due', 'grace', 'suspended', 'cancelled'], true), fn ($q) => $q->where('status', $status))
            ->latest('id')->paginate(50)->withQueryString();

        return Inertia::render('Platform/Subscriptions', [
            'filters' => ['status' => $status],
            'subscriptions' => collect($subs->items())->map(fn (SalonSubscription $s) => (Present::subscription($s) ?? []) + [
                'salon' => ['id' => $s->salon?->public_id, 'name' => $s->salon?->getTranslations('name'), 'slug' => $s->salon?->slug],
            ])->values(),
            'pagination' => ['page' => $subs->currentPage(), 'last' => $subs->lastPage(), 'total' => $subs->total()],
        ]);
    }

    public function coupons(): Response
    {
        return Inertia::render('Platform/Coupons', [
            'coupons' => Coupon::query()->latest('id')->get()->map(fn (Coupon $c) => [
                'id' => $c->public_id, 'code' => $c->code, 'calc' => $c->calc, 'value' => $c->value, 'currency' => $c->currency, 'duration' => $c->duration,
                'duration_months' => $c->duration_months, 'max_redemptions' => $c->max_redemptions, 'plan_codes' => $c->plan_codes,
                'expires_at' => $c->expires_at?->toIso8601ZuluString(), 'is_active' => $c->is_active,
                'redemptions' => DB::table('coupon_redemptions')->where('coupon_id', $c->id)->count(),
            ])->values(),
            'planCodes' => SubscriptionPlan::query()->orderBy('sort_order')->pluck('code'),
        ]);
    }

    public function saveCoupon(Request $request, ?string $coupon = null): JsonResponse
    {
        $model = $coupon === null ? new Coupon : (Coupon::query()->where('public_id', $coupon)->first() ?? throw new AppException(ErrorCode::NotFound));
        if ($coupon !== null) {
            // Issued coupons only switch on or off: their terms are what salons agreed to.
            $data = $request->validate(['is_active' => ['required', 'boolean']]);
            $model->forceFill(['is_active' => $data['is_active']])->save();
        } else {
            $data = $request->validate([
                'code' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{3,40}$/', Rule::unique('coupons', 'code')],
                'calc' => ['required', Rule::in(['percent', 'fixed'])],
                'value' => ['required', 'integer', 'min:1', $request->input('calc') === 'percent' ? 'max:10000' : 'max:100000000'],
                'currency' => ['required_if:calc,fixed', 'nullable', 'string', 'size:3'],
                'duration' => ['required', Rule::in(['once', 'repeating', 'forever'])], 'duration_months' => ['required_if:duration,repeating', 'nullable', 'integer', 'min:1', 'max:36'],
                'max_redemptions' => ['nullable', 'integer', 'min:1'], 'plan_codes' => ['nullable', 'array'], 'plan_codes.*' => ['string', Rule::exists('subscription_plans', 'code')],
                'expires_at' => ['nullable', 'date', 'after:now'],
            ]);
            $model->fill($data + ['is_active' => true]);
            $model->code = strtoupper($data['code']);
            $model->currency = $data['calc'] === 'fixed' ? strtoupper((string) $data['currency']) : null;
            $model->plan_codes = ($data['plan_codes'] ?? []) === [] ? null : $data['plan_codes'];
            $model->save();
        }
        AuditLogger::record($coupon === null ? 'platform.coupon_created' : 'platform.coupon_updated', $model, new: ['code' => $model->code, 'active' => $model->is_active], actor: $this->admin($request));

        return ApiResponse::success(['id' => $model->public_id, 'code' => $model->code, 'is_active' => $model->is_active], status: $coupon === null ? 201 : 200);
    }

    private function resync(int $planId): void
    {
        $sync = app(FeatureSync::class);
        SalonSubscription::query()->where('plan_id', $planId)->whereIn('status', SalonSubscription::LIVE)->pluck('salon_id')->unique()->each(fn ($id) => $sync((int) $id));
    }

    private function admin(Request $request): PlatformAdmin
    {
        $a = $request->user('platform');

        return $a instanceof PlatformAdmin ? $a : throw new AppException(ErrorCode::Unauthenticated);
    }
}
