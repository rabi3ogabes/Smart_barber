<?php

namespace App\Modules\Wallet\Jobs;

use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Wallet\Models\WalletPass;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** The design changed: refresh every installed card of the program (one job per card). */
final class RefreshProgramPasses implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly int $salonId, public readonly int $programId)
    {
        $this->onQueue('notifications');
    }

    public function handle(): void
    {
        $salon = Salon::query()->find($this->salonId);
        if ($salon === null) {
            return;
        }
        Tenancy::runAs($salon, function () {
            WalletPass::query()->where('program_id', $this->programId)
                ->where(fn ($q) => $q->whereNotNull('apple_added_at')->orWhereNotNull('google_object_id'))
                ->select('id')->chunkById(500, function ($passes) {
                    foreach ($passes as $pass) {
                        RefreshWalletPass::dispatch($this->salonId, (int) $pass->id);
                    }
                });
        });
    }
}
