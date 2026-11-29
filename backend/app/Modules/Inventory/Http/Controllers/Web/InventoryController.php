<?php

namespace App\Modules\Inventory\Http\Controllers\Web;

use App\Core\Authorization\Access;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Modules\Inventory\Actions\StockOperations;
use App\Modules\Inventory\Models\BranchStock;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Support\InventoryScope as S;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Stock by branch (ADR-018): on hand, thresholds, the movement ledger, adjustments, use in a
 * service, transfers, and barcode lookup. Branch-scoped per permission; out of scope is 404.
 */
final class InventoryController
{
    public function page(Request $request): Response
    {
        $user = $this->user($request);
        $branches = S::branches($user);
        $branch = collect($branches)->firstWhere('public_id', $request->query('branch')) ?? ($branches[0] ?? null);
        $stock = $branch === null ? collect() : BranchStock::query()->where('branch_id', $branch->id)->get()->keyBy('product_id');
        $products = Product::query()->orderBy('id')->get();

        return Inertia::render('Inventory/Index', [
            'branch' => $branch?->public_id,
            'branches' => array_map(fn ($b) => ['id' => $b->public_id, 'name' => $b->getTranslations('name')], $branches),
            'rows' => $products->map(fn (Product $p) => S::productJson($p) + [
                'on_hand' => (int) ($stock[$p->id]->on_hand ?? 0),
                'threshold' => $stock[$p->id]->low_stock_threshold ?? null,
                'low' => isset($stock[$p->id]) && $stock[$p->id]->isLow(),
            ])->values(),
            'can' => [
                'adjust' => $branch !== null && Access::allowsInBranches($user, 'inventory.adjust', [$branch->id]),
                'transfer' => Access::scope($user, 'inventory.transfer') !== null && count($branches) > 1,
                'manage' => Access::scope($user, 'inventory.manage') !== null,
                'purchase_orders' => Access::scope($user, 'purchase_order.manage') !== null,
                'stocktake' => $branch !== null && Access::allowsInBranches($user, 'stocktake.perform', [$branch->id]),
            ],
        ]);
    }

    /** The ledger for a branch, optionally one product, newest first. */
    public function movements(Request $request): JsonResponse
    {
        $data = $request->validate(['branch' => ['required', 'string', 'size:26'], 'product' => ['nullable', 'string', 'size:26']]);
        $branch = S::branch($this->user($request), 'inventory.view', $data['branch']);
        $q = InventoryMovement::query()->with('product')->where('branch_id', $branch->id)->latest('id');
        if (isset($data['product'])) {
            $q->where('product_id', S::product($data['product'])->id);
        }

        return ApiResponse::success($q->limit(100)->get()->map(fn (InventoryMovement $m) => S::movement($m, $branch))->all());
    }

    public function adjust(Request $request, StockOperations $ops): JsonResponse
    {
        $data = $request->validate(['branch' => ['required', 'string', 'size:26'], 'product' => ['required', 'string', 'size:26'],
            'quantity' => ['required', 'integer', 'not_in:0', 'between:-100000,100000'], 'reason' => ['required', 'string', 'min:3', 'max:190']]);
        $user = $this->user($request);
        $m = $ops->adjust(S::branch($user, 'inventory.adjust', $data['branch']), S::product($data['product']), (int) $data['quantity'], $data['reason'], $user);

        return ApiResponse::success(S::movement($m->load('product')), status: 201);
    }

    public function useInService(Request $request, StockOperations $ops): JsonResponse
    {
        $data = $request->validate(['branch' => ['required', 'string', 'size:26'], 'product' => ['required', 'string', 'size:26'], 'quantity' => ['required', 'integer', 'between:1,1000']]);
        $user = $this->user($request);
        $m = $ops->useInService(S::branch($user, 'inventory.adjust', $data['branch']), S::product($data['product']), (int) $data['quantity'], $user);

        return ApiResponse::success(S::movement($m->load('product')), status: 201);
    }

    public function transfer(Request $request, StockOperations $ops): JsonResponse
    {
        $data = $request->validate(['from' => ['required', 'string', 'size:26'], 'to' => ['required', 'string', 'size:26', 'different:from'],
            'product' => ['required', 'string', 'size:26'], 'quantity' => ['required', 'integer', 'between:1,100000'], 'note' => ['nullable', 'string', 'max:190']]);
        $user = $this->user($request);
        [$out, $in] = $ops->transfer(S::branch($user, 'inventory.transfer', $data['from']), S::branch($user, 'inventory.transfer', $data['to']),
            S::product($data['product']), (int) $data['quantity'], $user, $data['note'] ?? null);

        return ApiResponse::success(['out' => S::movement($out->load('product')), 'in' => S::movement($in->load('product'))], status: 201);
    }

    public function threshold(Request $request, StockOperations $ops): JsonResponse
    {
        $data = $request->validate(['branch' => ['required', 'string', 'size:26'], 'product' => ['required', 'string', 'size:26'], 'threshold' => ['nullable', 'integer', 'between:0,100000']]);
        $stock = $ops->setThreshold(S::branch($this->user($request), 'inventory.manage', $data['branch']), S::product($data['product']), $data['threshold'] ?? null);

        return ApiResponse::success(['on_hand' => $stock->on_hand, 'threshold' => $stock->low_stock_threshold, 'low' => $stock->isLow()]);
    }

    /**
     * Barcode or SKU → product, with stock at the branch when the user may see stock there. Used
     * by the POS scanner and the inventory screens.
     */
    public function lookup(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:64'], 'branch' => ['nullable', 'string', 'size:26']]);
        $user = $this->user($request);
        abort_unless(Access::scope($user, 'inventory.view') !== null || Access::scope($user, 'pos.access') !== null, 403);
        $product = S::lookup($data['code']);
        $onHand = null;
        if (isset($data['branch']) && Access::scope($user, 'inventory.view') !== null) {
            $branch = S::branch($user, 'inventory.view', $data['branch']);
            $onHand = (int) BranchStock::query()->where('branch_id', $branch->id)->where('product_id', $product->id)->value('on_hand');
        }

        return ApiResponse::success(S::productJson($product) + ['on_hand' => $onHand]);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
