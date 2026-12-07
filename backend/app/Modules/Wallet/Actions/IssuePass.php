<?php

namespace App\Modules\Wallet\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Modules\Customer\Models\Customer;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Wallet\Models\WalletCardDesign;
use App\Modules\Wallet\Models\WalletPass;
use App\Modules\Wallet\Support\WalletAccess;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

/**
 * The customer's card for the salon's active wallet program, created on first use. Idempotent:
 * one pass per program and customer (unique), so a retried request returns the same card.
 */
final class IssuePass
{
    public function __invoke(Customer $customer, ?WalletCardDesign $card = null): WalletPass
    {
        $card ??= WalletAccess::activeCard();
        if ($card === null || ! WalletAccess::enabled()) {
            throw new AppException(ErrorCode::WalletNotAvailable);
        }
        $existing = WalletPass::query()->where('program_id', $card->program_id)->where('customer_id', $customer->id)->first();
        if ($existing !== null) {
            return $existing;
        }
        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                return WalletPass::query()->create([
                    'program_id' => $card->program_id,
                    'customer_id' => $customer->id,
                    'serial' => (string) Str::uuid(),
                    'token' => Str::random(40),
                    'desk_code' => self::deskCode(),
                    'auth_token' => Str::random(40),
                ]);
            } catch (UniqueConstraintViolationException) {
                $existing = WalletPass::query()->where('program_id', $card->program_id)->where('customer_id', $customer->id)->first();
                if ($existing !== null) {
                    return $existing; // a concurrent request created it
                }
                // else: a desk code collided; try another
            }
        }
        throw new AppException(ErrorCode::ServerError);
    }

    /** Eight characters without look-alikes (no 0/O, 1/I/L), shown as XXXX-XXXX. */
    public static function deskCode(): string
    {
        $alphabet = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
        $out = '';
        for ($i = 0; $i < 8; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $out;
    }

    /** Normalise what staff type or scan: a card URL, a code with or without the dash. */
    public static function normalizeCode(string $input): ?string
    {
        $input = trim($input);
        if (preg_match('#/w/([A-Za-z0-9]{40})#', $input, $m) === 1) {
            return 'token:'.$m[1];
        }
        $code = strtoupper((string) preg_replace('/[\s\-]/', '', $input));

        return preg_match('/^[2-9A-HJKMNP-Z]{8}$/', $code) === 1 ? 'code:'.$code : null;
    }

    public static function findByInput(string $input): ?WalletPass
    {
        $key = self::normalizeCode($input);
        if ($key === null) {
            return null;
        }
        [$kind, $value] = explode(':', $key, 2);

        return WalletPass::query()->where($kind === 'token' ? 'token' : 'desk_code', $value)->first();
    }

    /** Is the program still a punch card (wallet cards show stamps only)? */
    public static function eligible(LoyaltyProgram $program): bool
    {
        return $program->type === LoyaltyProgram::PUNCH_CARD && ! $program->trashed();
    }
}
