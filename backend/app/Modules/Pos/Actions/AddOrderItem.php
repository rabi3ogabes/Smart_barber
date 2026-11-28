<?php

namespace App\Modules\Pos\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceAddon;
use App\Modules\Catalog\Pricing\PricingService;
use App\Modules\Customer\Models\Customer;
use App\Modules\Inventory\Models\Product;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderItem;
use App\Modules\Pos\Support\OrderCalculator;
use App\Modules\Pos\Support\OrderLock;
use App\Modules\Staff\Models\Barber;
use Illuminate\Support\Facades\DB;

/**
 * Adds a line to a draft. Prices come from the server, never the client: services through
 * PricingService (barber > branch > base), add-ons and products from the catalog. Only a tip has a
 * typed amount. A balance-due line takes the customer's outstanding amount from the dues ledger.
 */
final class AddOrderItem
{
    public function __construct(private readonly PricingService $pricing, private readonly OrderCalculator $calculator) {}

    public function __invoke(PosOrder $order, ItemType $type, ?string $ref, int $quantity = 1, ?Barber $barber = null, ?int $amountMinor = null): PosOrderItem
    {
        return DB::transaction(function () use ($order, $type, $ref, $quantity, $barber, $amountMinor) {
            $order = OrderLock::draft($order);
            $salon = Salon::query()->findOrFail($order->salon_id);
            $branch = Branch::query()->findOrFail($order->branch_id);
            $rate = (int) $salon->tax_rate_bp;
            if ($barber !== null && ! $barber->branches()->whereKey($branch->id)->exists()) {
                throw new AppException(ErrorCode::BarberNotEligible);
            }

            $attrs = match ($type) {
                ItemType::Service => $this->service($branch, $ref, $barber, $rate),
                ItemType::Addon => $this->addon($ref, $rate),
                ItemType::Product => $this->product($ref, $rate),
                ItemType::Tip => $this->tip($amountMinor),
                ItemType::Due => $this->due($order),
                // Memberships are sold through the Membership module (it prices the plan or renewal).
                ItemType::Membership => throw new AppException(ErrorCode::PosItemInvalid),
            };
            $quantity = $type === ItemType::Product ? max(1, min($quantity, 99)) : 1;

            $item = PosOrderItem::query()->create($attrs + [
                'pos_order_id' => $order->id,
                'type' => $type,
                'quantity' => $quantity,
                'barber_id' => $barber?->id,
                'sort_order' => (int) PosOrderItem::query()->where('pos_order_id', $order->id)->max('sort_order') + 1,
            ]);
            $this->calculator->recalculate($order);

            return $item->refresh();
        });
    }

    /** @return array<string, mixed> */
    private function service(Branch $branch, ?string $ref, ?Barber $barber, int $rate): array
    {
        $service = Service::query()->where('public_id', $ref)->where('is_active', true)->first() ?? throw new AppException(ErrorCode::PosItemInvalid);

        return ['item_type' => $service->getMorphClass(), 'item_id' => $service->id, 'name' => $service->getTranslations('name'),
            'unit_price' => $this->pricing->servicePriceAt($service, $branch, $barber)->minor(), 'tax_rate_bp' => $service->tax_class->rateBp($rate)];
    }

    /** @return array<string, mixed> */
    private function addon(?string $ref, int $rate): array
    {
        $addon = ServiceAddon::query()->where('public_id', $ref)->where('is_active', true)->first() ?? throw new AppException(ErrorCode::PosItemInvalid);

        return ['item_type' => $addon->getMorphClass(), 'item_id' => $addon->id, 'name' => $addon->getTranslations('name'),
            'unit_price' => $addon->priceMoney()->minor(), 'tax_rate_bp' => $addon->tax_class->rateBp($rate)];
    }

    /** @return array<string, mixed> */
    private function product(?string $ref, int $rate): array
    {
        $product = Product::query()->where('public_id', $ref)->where('is_active', true)->first() ?? throw new AppException(ErrorCode::PosItemInvalid);

        return ['item_type' => $product->getMorphClass(), 'item_id' => $product->id, 'name' => $product->getTranslations('name'),
            'unit_price' => $product->retail_price, 'tax_rate_bp' => $product->tax_class->rateBp($rate)];
    }

    /** @return array<string, mixed> */
    private function tip(?int $amountMinor): array
    {
        if ($amountMinor === null || $amountMinor <= 0 || $amountMinor > 10_000_000) {
            throw new AppException(ErrorCode::PaymentAmountInvalid);
        }

        return ['name' => ['ar' => 'إكرامية', 'en' => 'Tip'], 'unit_price' => $amountMinor, 'tax_rate_bp' => 0];
    }

    /** @return array<string, mixed> */
    private function due(PosOrder $order): array
    {
        $customer = $order->customer_id !== null ? Customer::query()->find($order->customer_id) : null;
        $owed = $customer?->balanceOwed() ?? 0;
        if ($owed <= 0 || PosOrderItem::query()->where('pos_order_id', $order->id)->where('type', ItemType::Due->value)->exists()) {
            throw new AppException(ErrorCode::PosItemInvalid);
        }

        return ['item_type' => 'customer', 'item_id' => $customer->id, 'name' => ['ar' => 'رصيد مستحق', 'en' => 'Balance due'], 'unit_price' => $owed, 'tax_rate_bp' => 0];
    }
}
