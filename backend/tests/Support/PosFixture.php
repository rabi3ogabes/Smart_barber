<?php

namespace Tests\Support;

use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Inventory\Models\Product;
use App\Modules\Payment\Support\PaymentMethods;
use App\Modules\Pos\Actions\AddOrderItem;
use App\Modules\Pos\Actions\CashShifts;
use App\Modules\Pos\Actions\OpenOrder;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Models\CashShift;
use App\Modules\Pos\Models\PosOrder;
use Tests\TestCase;

/**
 * BookingFixture plus a product (QAR 45), payment methods and helpers to build orders.
 */
final class PosFixture
{
    public BookingFixture $b;

    public Product $wax;

    public static function make(TestCase $test, string $slug = 'salon-a', int $taxBp = 0, bool $inclusive = true): self
    {
        $f = new self;
        $f->b = BookingFixture::make($test, $slug);
        Salon::query()->whereKey($f->b->salon->id)->update(['tax_rate_bp' => $taxBp, 'prices_include_tax' => $inclusive]);
        $f->b->salon = $f->b->salon->fresh();
        $f->b->run(function () use ($f) {
            PaymentMethods::for($f->b->salon);
            $f->wax = Product::query()->create(['name' => ['ar' => 'شمع', 'en' => 'Hair wax'], 'sku' => 'WAX-1', 'retail_price' => 4500]);
        });

        return $f;
    }

    public function owner(): User
    {
        return $this->b->owner;
    }

    /**
     * @param  list<array{0: ItemType, 1?: string|null, 2?: int, 3?: int|null}>  $lines  [type, ref, qty, amount]
     */
    public function order(array $lines = [], ?User $actor = null): PosOrder
    {
        return $this->b->run(function () use ($lines, $actor) {
            $order = app(OpenOrder::class)($this->b->branch, $actor ?? $this->owner(), $this->b->customer);
            foreach ($lines as $l) {
                app(AddOrderItem::class)($order, $l[0], $l[1] ?? null, $l[2] ?? 1, $l[0] === ItemType::Service ? $this->b->barberA : null, $l[3] ?? null);
            }

            return $order->refresh();
        });
    }

    public function haircutOrder(): PosOrder
    {
        return $this->order([[ItemType::Service, $this->b->haircut->public_id]]);
    }

    public function openShift(int $float = 10000): CashShift
    {
        return $this->b->run(fn () => app(CashShifts::class)->open($this->b->branch, $this->owner(), $float));
    }

    /**
     * @template T
     *
     * @param  callable(): T  $fn
     * @return T
     */
    public function run(callable $fn): mixed
    {
        return $this->b->run($fn);
    }
}
