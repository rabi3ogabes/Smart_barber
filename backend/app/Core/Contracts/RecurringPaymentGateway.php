<?php

namespace App\Core\Contracts;

use App\Core\Money\Money;

/**
 * A gateway that can charge a customer's saved payment method without them present (membership
 * renewals). Optional: a gateway without it means renewals are charged at the POS.
 */
interface RecurringPaymentGateway extends PaymentGateway
{
    /**
     * @param  array<string, string>  $metadata
     * @return array{reference: string, status: string} status: succeeded, pending (webhook follows) or failed
     */
    public function chargeSaved(string $savedMethodRef, Money $amount, string $description, array $metadata = []): array;
}
