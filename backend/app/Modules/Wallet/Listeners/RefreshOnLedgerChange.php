<?php

namespace App\Modules\Wallet\Listeners;

use App\Core\Tenancy\Tenancy;
use App\Modules\Loyalty\Events\LoyaltyLedgerChanged;
use App\Modules\Wallet\Jobs\RefreshWalletPass;
use App\Modules\Wallet\Models\WalletPass;

/** Stamps or rewards changed: refresh the customer's installed wallet card, if they have one. */
final class RefreshOnLedgerChange
{
    public function handle(LoyaltyLedgerChanged $event): void
    {
        $passId = Tenancy::bypass(fn () => WalletPass::query()->where('salon_id', $event->salonId)
            ->where('program_id', $event->programId)->where('customer_id', $event->customerId)
            ->where(fn ($q) => $q->whereNotNull('apple_added_at')->orWhereNotNull('google_object_id'))
            ->value('id'));
        if ($passId !== null) {
            RefreshWalletPass::dispatch($event->salonId, (int) $passId);
        }
    }
}
