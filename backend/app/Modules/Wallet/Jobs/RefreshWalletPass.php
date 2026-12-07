<?php

namespace App\Modules\Wallet\Jobs;

use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Wallet\Contracts\AppleWallet;
use App\Modules\Wallet\Contracts\GoogleWallet;
use App\Modules\Wallet\Models\WalletPass;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Brings a card up to date on the phone after its stamps, rewards or design changed: bumps the
 * pass version (Apple devices fetch it after the empty push) and PATCHes the Google object. Unique
 * per pass, so a burst of ledger rows collapses into one refresh.
 */
final class RefreshWalletPass implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 4;

    public int $uniqueFor = 60;

    /** @var list<int> */
    public array $backoff = [30, 120, 600];

    public function __construct(public readonly int $salonId, public readonly int $passId)
    {
        $this->onQueue('notifications');
    }

    public function uniqueId(): string
    {
        return (string) $this->passId;
    }

    public function handle(AppleWallet $apple, GoogleWallet $google): void
    {
        $salon = Salon::query()->find($this->salonId);
        if ($salon === null) {
            return;
        }
        Tenancy::runAs($salon, function () use ($apple, $google) {
            $pass = WalletPass::query()->find($this->passId);
            if ($pass === null) {
                return;
            }
            $pass->forceFill(['version' => $pass->version + 1, 'refreshed_at' => now()])->save();
            if ($apple->enabled() && $pass->apple_added_at !== null) {
                $apple->push($pass);
            }
            if ($google->enabled() && $pass->google_object_id !== null) {
                try {
                    $google->update($pass);
                } catch (Throwable $e) {
                    Log::warning('Google Wallet update failed', ['pass' => $pass->id, 'error' => $e->getMessage()]);
                    throw $e;
                }
            }
        });
    }
}
