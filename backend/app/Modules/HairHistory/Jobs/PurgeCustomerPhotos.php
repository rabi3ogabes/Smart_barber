<?php

namespace App\Modules\HairHistory\Jobs;

use App\Core\Contracts\StorageService;
use App\Core\Media\Media;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Deletes the files of photos whose consent was revoked (storage is an external call, rule 9).
 */
final class PurgeCustomerPhotos implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    /**
     * @param  list<int>  $mediaIds
     */
    public function __construct(public readonly int $salonId, public readonly array $mediaIds)
    {
        $this->onQueue('media');
    }

    public function handle(StorageService $storage): void
    {
        $salon = Salon::query()->find($this->salonId);
        if ($salon === null) {
            return;
        }
        Tenancy::runAs($salon, function () use ($storage) {
            foreach (Media::query()->whereIn('id', $this->mediaIds)->get() as $media) {
                $storage->delete($media);
            }
        });
    }
}
