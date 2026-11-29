<?php

namespace App\Modules\Inventory\Http\Controllers\Web;

use App\Core\Authorization\Access;
use App\Core\Identity\Models\User;
use App\Core\Money\Money;
use App\Core\Tenancy\Tenancy;
use App\Modules\Catalog\Enums\TaxClass;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\ProductCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Products: name, SKU, barcode, category, cost, retail price, tax class, retail vs professional use
 * (Phase 13 adds cost and use). Stock lives in the ledger (InventoryController).
 */
final class ProductController
{
    public function index(Request $request): Response
    {
        $currency = (string) (Tenancy::current()->currency ?? 'QAR');
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Products/Index', [
            'products' => Product::query()->with('category')->orderBy('id')->get()->map(fn (Product $p) => [
                'id' => $p->public_id,
                'name' => $p->getTranslations('name'),
                'sku' => $p->sku,
                'barcode' => $p->barcode,
                'category' => $p->category?->public_id,
                'price' => Money::ofMinor($p->retail_price, $currency),
                'cost' => Money::ofMinor($p->cost_amount, $currency),
                'usage' => $p->usage,
                'tax_class' => $p->tax_class->value,
                'is_active' => $p->is_active,
            ])->values(),
            'categories' => ProductCategory::query()->orderBy('sort_order')->orderBy('id')->get()
                ->map(fn (ProductCategory $c) => ['id' => $c->public_id, 'name' => $c->getTranslations('name')])->values(),
            'currency' => $currency,
            'canManage' => Access::scope($user, 'inventory.manage') !== null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManage($request);
        Product::query()->create($this->data($request));

        return back()->with('success', __('ui.products.saved'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->authorizeManage($request);
        $product->fill($this->data($request, $product))->save();

        return back()->with('success', __('ui.products.saved'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $this->authorizeManage($request);
        $data = $request->validate(['name.ar' => ['required', 'string', 'max:80'], 'name.en' => ['required', 'string', 'max:80']]);
        ProductCategory::query()->create(['name' => $data['name'], 'sort_order' => (int) ProductCategory::query()->max('sort_order') + 1]);

        return back()->with('success', __('ui.products.category_saved'));
    }

    /**
     * @return array<string, mixed>
     */
    private function data(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name.ar' => ['required', 'string', 'max:120'],
            'name.en' => ['required', 'string', 'max:120'],
            'sku' => ['required', 'string', 'max:64', Rule::unique('products', 'sku')->where('salon_id', Tenancy::id())->ignore($product?->id)],
            'barcode' => ['nullable', 'string', 'max:64'],
            'category' => ['nullable', 'string', 'size:26'],
            'price' => ['required', 'numeric', 'min:0', 'max:1000000', 'decimal:0,3'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:1000000', 'decimal:0,3'],
            'usage' => ['nullable', Rule::in(['retail', 'professional', 'both'])],
            'tax_class' => ['required', Rule::enum(TaxClass::class)],
            'is_active' => ['required', 'boolean'],
        ]);
        $currency = (string) (Tenancy::current()->currency ?? 'QAR');

        return [
            'name' => $data['name'],
            'sku' => $data['sku'],
            'barcode' => $data['barcode'] ?? null,
            'category_id' => isset($data['category']) ? ProductCategory::query()->where('public_id', $data['category'])->firstOrFail()->id : null,
            'retail_price' => Money::ofMajor((string) $data['price'], $currency)->minor(),
            'cost_amount' => Money::ofMajor((string) ($data['cost'] ?? 0), $currency)->minor(),
            'usage' => $data['usage'] ?? 'retail',
            'tax_class' => $data['tax_class'],
            'is_active' => (bool) $data['is_active'],
        ];
    }

    private function authorizeManage(Request $request): void
    {
        /** @var User $user */
        $user = $request->user();
        abort_if(Access::scope($user, 'inventory.manage') === null, 403);
    }
}
