<?php

namespace App\Modules\Pos\Http\Controllers\Web;

use App\Core\Authorization\Access;
use App\Core\Identity\Models\User;
use App\Core\Money\Money;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Tenancy;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceAddon;
use App\Modules\Catalog\Models\ServiceCategory;
use App\Modules\Catalog\Pricing\PricingService;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\ProductCategory;
use App\Modules\Payment\Support\PaymentMethods;
use App\Modules\Pos\Enums\OrderStatus;
use App\Modules\Pos\Http\Controllers\PosOrderController;
use App\Modules\Pos\Models\CashShift;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Support\OrderPresenter;
use App\Modules\Pos\Support\PosAccess;
use App\Modules\Pos\Support\PosSettings;
use App\Modules\Staff\Models\Barber;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The POS screen (tablet-first). The catalog shown carries server prices for the chosen branch; the
 * cart itself is the server order, edited through PosOrderController's JSON endpoints.
 */
final class PosPageController
{
    public function __invoke(Request $request, PricingService $pricing): Response
    {
        /** @var User $user */
        $user = $request->user();
        $salon = Tenancy::current() ?? abort(404);
        $branches = Access::visibleBranches($user)->filter(fn (Branch $b) => PosAccess::allows($user, 'pos.access', $b->id))->values();
        abort_if($branches->isEmpty(), 403);
        $q = $request->validate(['branch' => ['nullable', 'string', 'size:26'], 'order' => ['nullable', 'string', 'size:26']]);
        $branch = $branches->firstWhere('public_id', $q['branch'] ?? null) ?? $branches->first();

        $order = isset($q['order']) ? PosOrder::query()->where('public_id', $q['order'])->first() : null;
        if ($order !== null) {
            PosAccess::visible($user, $order);
            $branch = Branch::query()->find($order->branch_id) ?? $branch;
        }

        $services = Service::query()->where('is_active', true)
            ->whereDoesntHave('branchSettings', fn ($qq) => $qq->where('branch_id', $branch->id)->where('is_available', false))
            ->with(['category', 'addons' => fn ($qq) => $qq->where('is_active', true)])->orderBy('sort_order')->orderBy('id')->get();
        $prices = $pricing->branchPrices($branch, $services);
        $currency = $salon->currency;

        return Inertia::render('Pos/Index', [
            'branch' => ['id' => $branch->public_id, 'name' => $branch->getTranslations('name'), 'timezone' => $branch->timezone],
            'branches' => $branches->map(fn (Branch $b) => ['id' => $b->public_id, 'name' => $b->getTranslations('name')])->values(),
            'catalog' => [
                'categories' => ServiceCategory::query()->where('is_active', true)->orderBy('sort_order')->get()->map(fn (ServiceCategory $c) => ['id' => $c->public_id, 'name' => $c->getTranslations('name')])->values(),
                'services' => $services->filter(fn (Service $s) => isset($prices[$s->id]))->map(fn (Service $s) => [
                    'id' => $s->public_id,
                    'category' => $s->category?->public_id,
                    'name' => $s->getTranslations('name'),
                    'price' => $prices[$s->id],
                    'duration_minutes' => $s->duration_minutes,
                    'addons' => $s->addons->map(fn (ServiceAddon $a) => ['id' => $a->public_id, 'name' => $a->getTranslations('name'), 'price' => $a->priceMoney()])->values(),
                ])->values(),
                'product_categories' => ProductCategory::query()->orderBy('sort_order')->get()->map(fn (ProductCategory $c) => ['id' => $c->public_id, 'name' => $c->getTranslations('name')])->values(),
                'products' => Product::query()->where('is_active', true)->with('category')->orderBy('id')->get()->map(fn (Product $p) => [
                    'id' => $p->public_id, 'category' => $p->category?->public_id, 'name' => $p->getTranslations('name'), 'sku' => $p->sku, 'barcode' => $p->barcode,
                    'price' => Money::ofMinor($p->retail_price, $currency),
                ])->values(),
            ],
            'barbers' => Barber::query()->whereHas('branches', fn ($qq) => $qq->whereKey($branch->id))->orderBy('sort_order')->get()
                ->map(fn (Barber $b) => ['id' => $b->public_id, 'name' => $b->getTranslations('display_name')])->values(),
            'methods' => PaymentMethods::for($salon, true)->isNotEmpty() ? PosOrderController::methods() : [],
            'shift' => CashShift::query()->where('branch_id', $branch->id)->where('status', 'open')->value('public_id'),
            'order' => $order === null ? null : OrderPresenter::present($order, $user),
            'drafts' => PosOrder::query()->where('branch_id', $branch->id)->where('status', OrderStatus::Draft->value)->latest('id')->limit(12)->with('customer')->get()
                ->map(fn (PosOrder $o) => ['id' => $o->public_id, 'customer' => $o->customer?->name, 'total' => $o->money($o->total_amount), 'created_at' => $o->created_at->toIso8601ZuluString()])->values(),
            'currency' => $currency,
            'pricesIncludeTax' => (bool) $salon->prices_include_tax,
            'discountThresholdBp' => PosSettings::discountThresholdBp($salon),
            'can' => [
                'discount' => PosAccess::allows($user, 'pos.discount.apply', $branch->id),
                'discountAboveThreshold' => PosAccess::allows($user, 'pos.discount.above_threshold', $branch->id),
                'take' => PosAccess::allows($user, 'payment.take', $branch->id),
                'void' => PosAccess::allows($user, 'pos.order.void', $branch->id),
                'shift' => PosAccess::allows($user, 'cash_shift.operate', $branch->id),
            ],
        ]);
    }
}
