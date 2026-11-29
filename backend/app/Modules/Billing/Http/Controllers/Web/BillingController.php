<?php

namespace App\Modules\Billing\Http\Controllers\Web;

use App\Core\Authorization\Access;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Billing\Actions\PlatformPayments;
use App\Modules\Billing\Actions\Subscriptions;
use App\Modules\Billing\Models\Addon;
use App\Modules\Billing\Models\BillingCredit;
use App\Modules\Billing\Models\Coupon;
use App\Modules\Billing\Models\PlatformInvoice;
use App\Modules\Billing\Models\SalonSubscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Support\BillingPresenter as Present;
use App\Modules\Billing\Support\Entitlements;
use App\Modules\Billing\Support\InvoiceDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings → Billing (ADR-019): the plan, usage against its limits, invoices, and — for the owner
 * (`billing.manage`) — choosing or changing a plan with a proration preview, add-ons, a coupon,
 * cancelling, and paying an invoice through the gateway. Accountants see it (`billing.view`).
 * The salon always comes from the subdomain; nothing here accepts a salon id.
 */
final class BillingController
{
    public function page(Request $request): Response
    {
        $salonId = (int) Tenancy::id();
        $sub = Entitlements::subscription($salonId);

        return Inertia::render('Settings/Billing', [
            'subscription' => Present::subscription($sub),
            'plans' => SubscriptionPlan::query()->where('is_active', true)->where('is_public', true)->orderBy('sort_order')->get()->map(fn ($p) => Present::plan($p))->values(),
            'addons' => Addon::query()->where('is_active', true)->orderBy('sort_order')->get()->map(fn ($a) => Present::addon($a))->values(),
            'meters' => Present::meters($salonId),
            'invoices' => PlatformInvoice::query()->where('salon_id', $salonId)->latest('id')->limit(50)->get()->map(fn ($i) => Present::invoice($i))->values(),
            'credit' => Present::money(max(0, BillingCredit::balance($salonId)), $sub->currency ?? (Tenancy::current()->currency ?? 'QAR')),
            'canManage' => Access::scope($this->user($request), 'billing.manage') !== null,
            'everSubscribed' => $sub !== null,
        ]);
    }

    public function preview(Request $request): JsonResponse
    {
        $this->authorizeManage($request);
        $data = $request->validate(['plan' => ['required', 'string'], 'months' => ['required', 'integer', Rule::in(SubscriptionPlan::PERIODS)]]);
        $sub = $this->subscription();
        $plan = $this->plan($data['plan']);
        $p = app(Subscriptions::class)->previewChange($sub, $plan, (int) $data['months']);

        return ApiResponse::success([
            'lines' => array_map(fn (array $l) => ['description' => $l['description'], 'amount' => Present::money($l['amount'], $sub->currency)], $p['lines']),
            'net' => Present::money($p['net'], $sub->currency), 'period_restarts' => $p['period_restarts'],
            'remaining_days' => $p['remaining_days'], 'period_days' => $p['period_days'], 'blocked' => $p['blocked'],
        ]);
    }

    /** First plan: a trial when the salon never had one, else a paid start. */
    public function start(Request $request): JsonResponse
    {
        $data = $request->validate(['plan' => ['required', 'string'], 'months' => ['required', 'integer', Rule::in(SubscriptionPlan::PERIODS)], 'coupon' => ['nullable', 'string', 'max:40']]);
        $salon = $this->salon();
        $plan = $this->plan($data['plan']);
        $s = app(Subscriptions::class);
        $user = $this->user($request);
        $coupon = isset($data['coupon']) && $data['coupon'] !== '' ? (Coupon::query()->where('code', strtoupper(trim($data['coupon'])))->first() ?? throw new AppException(ErrorCode::CouponInvalid)) : null;
        $sub = Entitlements::subscription($salon->id) === null
            ? $s->startTrial($salon, $plan, (int) $data['months'], $user)
            : $s->subscribe($salon, $plan, (int) $data['months'], $coupon, $user);
        if ($coupon !== null && $sub->status === SalonSubscription::TRIALING) {
            $s->applyCoupon($sub, $coupon->code, $user);
        }

        return ApiResponse::success(Present::subscription($sub->refresh()), status: 201);
    }

    public function convert(Request $request): JsonResponse
    {
        return ApiResponse::success(Present::subscription(app(Subscriptions::class)->convertTrial($this->subscription())));
    }

    public function change(Request $request): JsonResponse
    {
        $data = $request->validate(['plan' => ['required', 'string'], 'months' => ['required', 'integer', Rule::in(SubscriptionPlan::PERIODS)]]);
        $r = app(Subscriptions::class)->changePlan($this->subscription(), $this->plan($data['plan']), (int) $data['months'], $this->user($request));

        return ApiResponse::success(['subscription' => Present::subscription($r['subscription']), 'invoice' => $r['invoice'] === null ? null : Present::invoice($r['invoice']),
            'credit' => Present::money($r['credit'], $r['subscription']->currency)]);
    }

    public function addAddon(Request $request): JsonResponse
    {
        $data = $request->validate(['addon' => ['required', 'string']]);
        $r = app(Subscriptions::class)->addAddon($this->subscription(), $this->addon($data['addon']), $this->user($request));

        return ApiResponse::success(['subscription' => Present::subscription($r['subscription']), 'invoice' => $r['invoice'] === null ? null : Present::invoice($r['invoice'])], status: 201);
    }

    public function removeAddon(Request $request, string $addon): JsonResponse
    {
        $sub = $this->subscription();
        $credit = app(Subscriptions::class)->removeAddon($sub, $this->addon($addon), $this->user($request));

        return ApiResponse::success(['subscription' => Present::subscription($sub->refresh()), 'credit' => Present::money($credit, $sub->currency)]);
    }

    public function coupon(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);
        $sub = $this->subscription();
        app(Subscriptions::class)->applyCoupon($sub, $data['code'], $this->user($request));

        return ApiResponse::success(Present::subscription($sub->refresh()));
    }

    public function cancel(Request $request): JsonResponse
    {
        return ApiResponse::success(Present::subscription(app(Subscriptions::class)->cancel($this->subscription(), $this->user($request))));
    }

    public function resume(Request $request): JsonResponse
    {
        return ApiResponse::success(Present::subscription(app(Subscriptions::class)->resume($this->subscription(), $this->user($request))));
    }

    public function pay(Request $request, string $invoice): JsonResponse
    {
        $link = app(PlatformPayments::class)->checkout($this->invoice($invoice), $request->getSchemeAndHttpHost().'/settings/billing?paid=1');

        return ApiResponse::success(['redirect_url' => $link['redirect_url']]);
    }

    public function pdf(Request $request, string $invoice): HttpResponse
    {
        if (Access::scope($this->user($request), 'billing.view') === null) {
            throw new AppException(ErrorCode::Forbidden);
        }
        $i = $this->invoice($invoice);

        return response(app(InvoiceDocument::class)->pdf($i), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.$i->number.'.pdf"']);
    }

    private function user(Request $request): User
    {
        $u = $request->user();

        return $u instanceof User ? $u : throw new AppException(ErrorCode::Unauthenticated);
    }

    private function authorizeManage(Request $request): void
    {
        if (Access::scope($this->user($request), 'billing.manage') === null) {
            throw new AppException(ErrorCode::Forbidden);
        }
    }

    private function salon(): Salon
    {
        return Tenancy::current() ?? throw new AppException(ErrorCode::Forbidden);
    }

    private function subscription(): SalonSubscription
    {
        return Entitlements::subscription((int) Tenancy::id()) ?? throw new AppException(ErrorCode::BillingNoSubscription);
    }

    private function plan(string $id): SubscriptionPlan
    {
        return SubscriptionPlan::query()->where('public_id', $id)->where('is_active', true)->first() ?? throw new AppException(ErrorCode::BillingPlanInvalid);
    }

    private function addon(string $id): Addon
    {
        return Addon::query()->where('public_id', $id)->first() ?? throw new AppException(ErrorCode::NotFound);
    }

    /** Only this salon's invoices (tenant isolation: the id alone never crosses salons). */
    private function invoice(string $id): PlatformInvoice
    {
        return PlatformInvoice::query()->where('public_id', $id)->where('salon_id', Tenancy::id())->first() ?? throw new AppException(ErrorCode::NotFound);
    }
}
