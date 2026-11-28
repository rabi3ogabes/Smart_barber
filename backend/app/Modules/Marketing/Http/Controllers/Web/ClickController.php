<?php

namespace App\Modules\Marketing\Http\Controllers\Web;

use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Marketing\Models\CampaignRecipient;
use Illuminate\Http\RedirectResponse;

/**
 * A campaign's tracked link: records the first click, then opens the salon in the app.
 */
final class ClickController
{
    public function __invoke(string $token): RedirectResponse
    {
        $r = Tenancy::bypass(fn () => CampaignRecipient::query()->where('token', $token)->first());
        if ($r === null) {
            abort(404);
        }
        $salon = Salon::query()->findOrFail($r->salon_id);
        Tenancy::runAs($salon, function () use ($r) {
            CampaignRecipient::query()->whereKey($r->id)->whereNull('clicked_at')->update(['clicked_at' => now()]);
        });

        return redirect()->away('smartbarber://salon/'.$salon->slug);
    }
}
