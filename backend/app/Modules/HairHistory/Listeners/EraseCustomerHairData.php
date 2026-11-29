<?php

namespace App\Modules\HairHistory\Listeners;

use App\Core\Contracts\StorageService;
use App\Core\Media\Media;
use App\Modules\Customer\Events\CustomerAnonymising;
use App\Modules\HairHistory\Models\HairHistory;
use App\Modules\HairHistory\Models\HairHistoryPhoto;
use Illuminate\Support\Facades\DB;

/**
 * Account deletion (Phase 15 audit, DATA-02): a customer's haircut photos are deleted (file and
 * media row) and the free-text notes about them cleared. The visits stay — services, barber and
 * dates are business records — but nothing identifies or describes the person any more.
 */
final class EraseCustomerHairData
{
    public function __construct(private readonly StorageService $storage) {}

    public function handle(CustomerAnonymising $event): void
    {
        $historyIds = HairHistory::query()->withoutGlobalScopes()->where('customer_id', $event->customer->id)->pluck('id');
        if ($historyIds->isEmpty()) {
            return;
        }
        $photos = HairHistoryPhoto::query()->withoutGlobalScopes()->whereIn('hair_history_id', $historyIds)->get();
        $mediaIds = $photos->pluck('media_id')->all();
        DB::table('hair_history_photos')->whereIn('id', $photos->pluck('id'))->delete();
        Media::query()->withoutGlobalScopes()->whereIn('id', $mediaIds)->get()->each(fn (Media $m) => $this->storage->delete($m));
        HairHistory::query()->withoutGlobalScopes()->whereIn('id', $historyIds)
            ->update(['notes_private' => null, 'notes_visible' => null, 'length_notes' => null, 'updated_at' => now()]);
        DB::table('customer_favourite_styles')->where('customer_id', $event->customer->id)->delete();
    }
}
