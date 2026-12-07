<?php

namespace App\Modules\Wallet\Contracts;

use App\Modules\Wallet\Models\WalletPass;

/** Apple Wallet store cards (.pkpass + PassKit web service + APNs). */
interface AppleWallet
{
    public function enabled(): bool;

    public function passTypeId(): string;

    /** The signed .pkpass archive with the card's current state. */
    public function build(WalletPass $pass): string;

    /** Ask every device holding this pass to fetch the new version; returns pushes accepted. */
    public function push(WalletPass $pass): int;

    /** @return array{ok: bool, message: string, details: array<string, mixed>} */
    public function check(): array;
}
