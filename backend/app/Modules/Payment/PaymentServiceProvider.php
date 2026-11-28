<?php

namespace App\Modules\Payment;

use App\Core\Contracts\PaymentGateway;
use App\Core\Providers\Fakes\FakePaymentGateway;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Support\Gateways;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/**
 * Payment module (L1): payment methods, the payments ledger, gateways and webhooks. It knows payables
 * only as a morph and never imports Pos (modules.md).
 */
final class PaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, fn () => Gateways::default() ?? new FakePaymentGateway);
    }

    public function boot(): void
    {
        Relation::morphMap(['payment' => Payment::class]);
    }
}
