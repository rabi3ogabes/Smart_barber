<?php

namespace App\Modules\HairHistory\Actions;

use App\Core\Contracts\StorageService;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\HairHistory\Models\HairHistory;
use App\Modules\HairHistory\Models\HairHistoryPhoto;
use App\Modules\HairHistory\Models\PhotoConsent;
use App\Modules\HairHistory\Support\HairAccess;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Adds a photo to a visit, ONLY under the customer's current photo consent for this salon (checked
 * with the consent ledger locked, and linked to the consent row it was taken under). The file is
 * stored as private, PII-flagged media; it is only ever served through short-lived signed URLs.
 */
final class AddHistoryPhoto
{
    public const MAX_PER_VISIT = 6;

    public function __construct(private readonly StorageService $storage) {}

    public function __invoke(HairHistory $history, User $actor, UploadedFile $file, string $angle): HairHistoryPhoto
    {
        $booking = $history->booking_id !== null ? Booking::query()->find($history->booking_id) : null;
        if ($booking === null || ! HairAccess::canRecordFor($actor, $booking)) {
            throw new AppException(ErrorCode::NotFound);
        }

        return DB::transaction(function () use ($history, $file, $angle) {
            $consent = PhotoConsent::query()->where('customer_id', $history->customer_id)->orderByDesc('id')->lockForUpdate()->first();
            if ($consent?->action !== 'granted') {
                throw new AppException(ErrorCode::PhotoConsentRequired);
            }
            if (HairHistoryPhoto::query()->where('hair_history_id', $history->id)->count() >= self::MAX_PER_VISIT) {
                throw new AppException(ErrorCode::HairPhotoLimit);
            }
            $media = $this->storage->store($file, 'hair-history', $history, containsPii: true);

            return HairHistoryPhoto::query()->create([
                'hair_history_id' => $history->id,
                'media_id' => $media->id,
                'angle' => $angle,
                'consent_id' => $consent->id,
            ]);
        });
    }
}
