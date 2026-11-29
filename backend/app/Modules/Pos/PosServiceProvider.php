<?php

namespace App\Modules\Pos;

use App\Modules\Payment\Events\PaymentSucceeded;
use App\Modules\Pos\Listeners\CompleteWhenPaidOnline;
use App\Modules\Pos\Models\CashShift;
use App\Modules\Pos\Models\Invoice;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderItem;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Pos module (L5): orders, checkout, refunds, invoices and credit notes, cash shifts, sales report.
 */
final class PosServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap(['pos_order' => PosOrder::class, 'pos_order_item' => PosOrderItem::class, 'invoice' => Invoice::class, 'cash_shift' => CashShift::class]);
        Event::listen(PaymentSucceeded::class, CompleteWhenPaidOnline::class);
    }
}
