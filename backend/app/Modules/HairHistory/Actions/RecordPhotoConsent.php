<?php

namespace App\Modules\HairHistory\Actions;

use App\Modules\Customer\Models\Customer;
use App\Modules\HairHistory\Jobs\PurgeCustomerPhotos;
use App\Modules\HairHistory\Models\HairHistory;
use App\Modules\HairHistory\Models\HairHistoryPhoto;
use App\Modules\HairHistory\Models\PhotoConsent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Appends a consent change for this salon. Revoking removes the customer's visit photos here at
 * once (the rows go now, so nothing can be shown again; the files are deleted by a queued job).
 * Repeating the current state writes nothing.
 */
final class RecordPhotoConsent
{
    public function __invoke(Customer $customer, bool $granted, string $channel, ?Model $actor = null): PhotoConsent
    {
        return DB::transaction(function () use ($customer, $granted, $channel, $actor) {
            $latest = PhotoConsent::query()->where('customer_id', $customer->id)->orderByDesc('id')->lockForUpdate()->first();
            $action = $granted ? 'granted' : 'revoked';
            if ($latest?->action === $action || ($latest === null && ! $granted)) {
                return $latest ?? new PhotoConsent(['customer_id' => $customer->id, 'action' => 'revoked', 'policy_version' => PhotoConsent::POLICY_VERSION, 'channel' => $channel]);
            }
            $row = PhotoConsent::query()->create([
                'customer_id' => $customer->id,
                'action' => $action,
                'policy_version' => PhotoConsent::POLICY_VERSION,
                'channel' => $channel,
                'actor_type' => $actor?->getMorphClass(),
                'actor_id' => $actor?->getKey(),
            ]);
            if (! $granted) {
                $photos = HairHistoryPhoto::query()->whereIn('hair_history_id', HairHistory::query()->where('customer_id', $customer->id)->select('id'));
                $mediaIds = (clone $photos)->pluck('media_id')->all();
                $photos->delete();
                if ($mediaIds !== []) {
                    PurgeCustomerPhotos::dispatch($customer->salon_id, $mediaIds)->afterCommit();
                }
            }

            return $row;
        });
    }
}
