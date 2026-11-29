<?php

namespace App\Modules\Inventory\Http\Controllers\Web;

use App\Core\Authorization\Access;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Modules\Inventory\Actions\PurchaseOrders;
use App\Modules\Inventory\Actions\Stocktakes;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\PurchaseOrder;
use App\Modules\Inventory\Models\Stocktake;
use App\Modules\Inventory\Models\Supplier;
use App\Modules\Inventory\Support\InventoryScope as S;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Suppliers, purchase orders and stock counts (ADR-018). Purchase orders need
 * `purchase_order.manage`; counts need `stocktake.perform` in the branch.
 */
final class PurchasingController
{
    public function purchaseOrders(Request $request): Response
    {
        $user = $this->user($request);

        return Inertia::render('Inventory/PurchaseOrders', [
            'orders' => PurchaseOrder::query()->with('supplier', 'branch')->latest('id')->limit(100)->get()->map(fn (PurchaseOrder $po) => $this->po($po, false))->values(),
            'suppliers' => Supplier::query()->orderBy('name')->get()->map(fn (Supplier $s) => $this->supplier($s))->values(),
            'branches' => array_map(fn ($b) => ['id' => $b->public_id, 'name' => $b->getTranslations('name')], S::branches($user)),
            'products' => Product::query()->where('is_active', true)->orderBy('id')->get()->map(fn (Product $p) => S::productJson($p))->values(),
        ]);
    }

    public function showPurchaseOrder(Request $request, string $po): JsonResponse
    {
        abort_unless(Access::scope($this->user($request), 'purchase_order.manage') !== null, 403);

        return ApiResponse::success($this->po($this->findPo($po), true));
    }

    public function savePurchaseOrder(Request $request, PurchaseOrders $pos, ?string $po = null): JsonResponse
    {
        $data = $request->validate([
            'branch' => ['required', 'string', 'size:26'], 'supplier' => ['required', 'string', 'size:26'],
            'expected_on' => ['nullable', 'date_format:Y-m-d'], 'notes' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:1', 'max:100'], 'lines.*.product' => ['required', 'string', 'size:26', 'distinct'],
            'lines.*.quantity' => ['required', 'integer', 'between:1,100000'], 'lines.*.unit_cost' => ['required', 'integer', 'between:0,100000000'],
        ]);
        $user = $this->user($request);
        $supplier = Supplier::query()->where('public_id', $data['supplier'])->first() ?? throw new AppException(ErrorCode::NotFound);
        $lines = array_map(fn (array $l) => ['product' => S::product($l['product']), 'quantity' => (int) $l['quantity'], 'unit_cost' => (int) $l['unit_cost']], $data['lines']);
        $saved = $pos->saveDraft($po === null ? null : $this->findPo($po), S::branch($user, 'inventory.view', $data['branch']), $supplier, $lines, $user, $data['expected_on'] ?? null, $data['notes'] ?? null);

        return ApiResponse::success($this->po($saved, true), status: $po === null ? 201 : 200);
    }

    public function transitionPurchaseOrder(Request $request, PurchaseOrders $pos, string $po, string $action): JsonResponse
    {
        $order = $this->findPo($po);
        $result = match ($action) {
            'order' => $pos->markOrdered($order),
            'cancel' => $pos->cancel($order),
            'receive' => $pos->receive($order, $this->received($request, $order), $this->user($request)),
            default => throw new AppException(ErrorCode::NotFound),
        };

        return ApiResponse::success($this->po($result, true));
    }

    public function saveSupplier(Request $request, ?string $supplier = null): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'contact_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'], 'email' => ['nullable', 'email', 'max:190'], 'notes' => ['nullable', 'string', 'max:1000']]);
        $s = $supplier === null ? new Supplier : (Supplier::query()->where('public_id', $supplier)->first() ?? throw new AppException(ErrorCode::NotFound));
        $s->fill($data)->save();

        return ApiResponse::success($this->supplier($s), status: $supplier === null ? 201 : 200);
    }

    public function stocktakes(Request $request): Response
    {
        $user = $this->user($request);
        $branches = S::branches($user);

        return Inertia::render('Inventory/Stocktakes', [
            'stocktakes' => Stocktake::query()->with('branch')->whereIn('branch_id', array_map(fn ($b) => $b->id, $branches))->latest('id')->limit(50)->get()
                ->map(fn (Stocktake $t) => $this->take($t, false))->values(),
            'branches' => array_map(fn ($b) => ['id' => $b->public_id, 'name' => $b->getTranslations('name'), 'can_count' => Access::allowsInBranches($user, 'stocktake.perform', [$b->id])], $branches),
        ]);
    }

    public function showStocktake(Request $request, string $stocktake): JsonResponse
    {
        return ApiResponse::success($this->take($this->findTake($request, $stocktake, 'inventory.view'), true));
    }

    public function startStocktake(Request $request, Stocktakes $takes): JsonResponse
    {
        $data = $request->validate(['branch' => ['required', 'string', 'size:26'], 'notes' => ['nullable', 'string', 'max:500']]);
        $user = $this->user($request);

        return ApiResponse::success($this->take($takes->start(S::branch($user, 'stocktake.perform', $data['branch']), $user, $data['notes'] ?? null), true), status: 201);
    }

    public function countStocktake(Request $request, Stocktakes $takes, string $stocktake): JsonResponse
    {
        $data = $request->validate(['counts' => ['required', 'array', 'max:2000'], 'counts.*.product' => ['required', 'string', 'size:26'], 'counts.*.counted' => ['nullable', 'integer', 'between:0,1000000']]);
        $take = $this->findTake($request, $stocktake, 'stocktake.perform');
        $ids = Product::withTrashed()->whereIn('public_id', array_column($data['counts'], 'product'))->pluck('id', 'public_id');
        $counts = [];
        foreach ($data['counts'] as $c) {
            if (isset($ids[$c['product']])) {
                $counts[(int) $ids[$c['product']]] = $c['counted'] ?? null;
            }
        }

        return ApiResponse::success($this->take($takes->count($take, $counts), true));
    }

    public function finishStocktake(Request $request, Stocktakes $takes, string $stocktake, string $action): JsonResponse
    {
        $take = $this->findTake($request, $stocktake, 'stocktake.perform');
        $done = match ($action) {
            'complete' => $takes->complete($take, $this->user($request)),
            'cancel' => $takes->cancel($take),
            default => throw new AppException(ErrorCode::NotFound),
        };

        return ApiResponse::success($this->take($done, true));
    }

    /** @return array<int, int> */
    private function received(Request $request, PurchaseOrder $po): array
    {
        $data = $request->validate(['lines' => ['required', 'array', 'min:1'], 'lines.*.product' => ['required', 'string', 'size:26'], 'lines.*.quantity' => ['required', 'integer', 'min:0']]);
        $items = $po->items()->with('product')->get()->keyBy(fn ($i) => $i->product?->public_id);
        $out = [];
        foreach ($data['lines'] as $l) {
            $item = $items->get($l['product']) ?? throw new AppException(ErrorCode::ValidationFailed);
            $out[$item->id] = (int) $l['quantity'];
        }

        return $out;
    }

    private function findPo(string $id): PurchaseOrder
    {
        return PurchaseOrder::query()->where('public_id', $id)->first() ?? throw new AppException(ErrorCode::NotFound);
    }

    private function findTake(Request $request, string $id, string $permission): Stocktake
    {
        $take = Stocktake::query()->where('public_id', $id)->first();
        if ($take === null || ! Access::allowsInBranches($this->user($request), $permission, [$take->branch_id])) {
            throw new AppException(ErrorCode::NotFound);
        }

        return $take;
    }

    /** @return array<string, mixed> */
    private function po(PurchaseOrder $po, bool $lines): array
    {
        $po->loadMissing('supplier', 'branch');
        $out = [
            'id' => $po->public_id, 'reference' => $po->reference, 'status' => $po->status,
            'supplier' => ['id' => $po->supplier?->public_id, 'name' => $po->supplier?->name],
            'branch' => ['id' => $po->branch?->public_id, 'name' => $po->branch?->getTranslations('name')],
            'expected_on' => $po->expected_on?->format('Y-m-d'), 'total' => S::money($po->total_amount), 'notes' => $po->notes,
            'ordered_at' => $po->ordered_at?->toIso8601ZuluString(), 'received_at' => $po->received_at?->toIso8601ZuluString(), 'created_at' => $po->created_at->toIso8601ZuluString(),
        ];
        if ($lines) {
            $out['lines'] = $po->items()->with('product')->get()->map(fn ($i) => [
                'product' => $i->product ? S::productJson($i->product) : null, 'ordered' => $i->qty_ordered, 'received' => $i->qty_received,
                'unit_cost' => S::money($i->unit_cost), 'total' => S::money($i->qty_ordered * $i->unit_cost),
            ])->values()->all();
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private function take(Stocktake $t, bool $lines): array
    {
        $t->loadMissing('branch');
        $out = [
            'id' => $t->public_id, 'status' => $t->status, 'branch' => ['id' => $t->branch?->public_id, 'name' => $t->branch?->getTranslations('name')],
            'notes' => $t->notes, 'created_at' => $t->created_at->toIso8601ZuluString(), 'completed_at' => $t->completed_at?->toIso8601ZuluString(),
        ];
        if ($lines) {
            $out['lines'] = $t->lines()->with('product')->orderBy('id')->get()->map(fn ($l) => [
                'product' => $l->product ? ['id' => $l->product->public_id, 'name' => $l->product->getTranslations('name'), 'sku' => $l->product->sku, 'barcode' => $l->product->barcode] : null,
                'expected' => $l->expected_qty, 'counted' => $l->counted_qty, 'variance' => $l->variance,
            ])->values()->all();
            $variance = Stocktakes::variance($t);
            $out['report'] = array_merge($variance, ['variance_value' => S::money($variance['variance_amount']),
                'lines' => array_map(fn (array $l) => $l + ['value' => S::money($l['value_amount'])], $variance['lines'])]);
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private function supplier(Supplier $s): array
    {
        return ['id' => $s->public_id, 'name' => $s->name, 'contact_name' => $s->contact_name, 'phone' => $s->phone, 'email' => $s->email, 'notes' => $s->notes];
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
