<?php

namespace App\Modules\Wallet\Contracts;

use App\Modules\Wallet\Models\WalletPass;

/** Google Wallet loyalty cards (save JWT + REST updates). Also how Samsung phones get the card. */
interface GoogleWallet
{
    public function enabled(): bool;

    /** The "Add to Google Wallet" link (a signed save JWT). */
    public function saveUrl(WalletPass $pass): string;

    /** Push the card's current state; false when the customer never saved it. */
    public function update(WalletPass $pass): bool;

    /** @return array{ok: bool, message: string, details: array<string, mixed>} */
    public function check(): array;
}
