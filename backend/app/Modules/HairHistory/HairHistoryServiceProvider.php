<?php

namespace App\Modules\HairHistory;

use App\Modules\HairHistory\Models\HaircutStyle;
use App\Modules\HairHistory\Models\HairHistory;
use App\Modules\HairHistory\Models\PhotoConsent;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/**
 * HairHistory module (L5): haircut styles (salon + platform defaults), visit records, consented
 * photos, favourite styles and "Same as last time".
 */
final class HairHistoryServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap([
            'haircut_style' => HaircutStyle::class,
            'hair_history' => HairHistory::class,
            'photo_consent' => PhotoConsent::class,
        ]);
    }
}
