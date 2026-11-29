<?php

namespace App\Modules\AiStudio\Listeners;

use App\Modules\AiStudio\Actions\DeleteSession;
use App\Modules\AiStudio\Models\StudioSession;
use App\Modules\Customer\Events\CustomerAnonymising;
use Illuminate\Support\Facades\DB;

/**
 * Account deletion (Phase 15 audit, DATA-02): every AI Studio session of the customer is deleted the
 * way the customer would delete it themselves — face photo and results purged, saved styles gone —
 * and the style recommendations removed.
 */
final class EraseCustomerStudioData
{
    public function __construct(private readonly DeleteSession $delete) {}

    public function handle(CustomerAnonymising $event): void
    {
        StudioSession::query()->withoutGlobalScopes()->where('customer_id', $event->customer->id)->where('status', '!=', 'deleted')->get()
            ->each(fn (StudioSession $s) => ($this->delete)($s));
        DB::table('ai_recommendations')->where('customer_id', $event->customer->id)->delete();
    }
}
