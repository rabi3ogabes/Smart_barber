<?php

namespace App\Modules\Inventory\Support;

use App\Core\Authorization\Access;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Core\Money\Money;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Tenancy;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\Product;

/**
 * Branch scope for inventory permissions (permissions.md: B = assigned branches only), and the
 * shared JSON shapes. A branch outside the user's scope is 404.
 */
final class InventoryScope
{
    /** The branch, if the user holds $permission there. */
    public static function branch(User $user, string $permission, string $publicId): Branch
    {
        $branch = Branch::query()->where('public_id', $publicId)->first();
        if ($branch === null || ! Access::allowsInBranches($user, $permission, [$branch->id])) {
            throw new AppException(ErrorCode::NotFound);
        }

        return $branch;
    }

    /** @return list<Branch> branches where the user may see stock */
    public static function branches(User $user): array
    {
        $ids = Access::branchIds($user, Tenancy::membership(), 'inventory.view');

        return Branch::query()->where('is_active', true)->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))->orderBy('sort_order')->orderBy('id')->get()->all();
    }

    public static function product(string $publicId): Product
    {
        return Product::query()->where('public_id', $publicId)->first() ?? throw new AppException(ErrorCode::NotFound);
    }

    /** A product by barcode or SKU (scanners type the barcode and press Enter). */
    public static function lookup(string $code): Product
    {
        $code = trim($code);

        return Product::query()->where('is_active', true)->where(fn ($q) => $q->where('barcode', $code)->orWhere('sku', $code))->orderByRaw('barcode = ? desc', [$code])->first()
            ?? throw new AppException(ErrorCode::ProductNotFound);
    }

    /** @return array{amount: int, currency: string, formatted: string} */
    public static function money(int $minor): array
    {
        return Money::ofMinor($minor, (string) (Tenancy::current()->currency ?? 'QAR'))->toArray();
    }

    /** @return array<string, mixed> */
    public static function productJson(Product $p): array
    {
        return [
            'id' => $p->public_id, 'name' => $p->getTranslations('name'), 'sku' => $p->sku, 'barcode' => $p->barcode,
            'usage' => $p->usage, 'price' => self::money($p->retail_price), 'cost' => self::money($p->cost_amount), 'is_active' => $p->is_active,
        ];
    }

    /** @return array<string, mixed> */
    public static function movement(InventoryMovement $m, ?Branch $branch = null): array
    {
        return [
            'id' => $m->id, 'type' => $m->type, 'quantity' => $m->quantity, 'unit_cost' => self::money($m->unit_cost),
            'product' => $m->product ? ['id' => $m->product->public_id, 'name' => $m->product->getTranslations('name'), 'sku' => $m->product->sku] : null,
            'branch' => $branch?->public_id, 'reason' => $m->reason, 'transfer_group' => $m->transfer_group,
            'source' => $m->source_type, 'at' => $m->created_at->toIso8601ZuluString(),
        ];
    }
}
