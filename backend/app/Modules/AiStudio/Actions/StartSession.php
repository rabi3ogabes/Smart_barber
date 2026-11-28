<?php

namespace App\Modules\AiStudio\Actions;

use App\Core\Contracts\StorageService;
use App\Core\Tenancy\Models\Salon;
use App\Modules\AiStudio\Models\StudioSession;
use App\Modules\AiStudio\Support\PhotoPreparer;
use App\Modules\AiStudio\Support\StudioLimits;
use App\Modules\Customer\Models\Customer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Starts a session from a face photo: prepared (EXIF stripped, upright, ≤ 1024 px) and stored once
 * as private PII media — the original that every try-on reads and none ever changes. It is purged
 * after the salon's retention days (default 30).
 */
final class StartSession
{
    public function __construct(private readonly PhotoPreparer $photos, private readonly StorageService $storage) {}

    public function __invoke(Salon $salon, Customer $customer, UploadedFile $upload): StudioSession
    {
        $prepared = $this->photos->prepare($upload);
        $tmp = tempnam(sys_get_temp_dir(), 'sb-ai-') ?: throw new \RuntimeException('No temp file');
        file_put_contents($tmp, $prepared['bytes']);
        try {
            return DB::transaction(function () use ($salon, $customer, $tmp) {
                $session = StudioSession::query()->create([
                    'customer_id' => $customer->id,
                    'status' => 'active',
                    'delete_after' => now()->addDays(StudioLimits::retentionDays($salon)),
                ]);
                $media = $this->storage->store(new UploadedFile($tmp, 'original.jpg', 'image/jpeg', null, true), 'ai-originals', $session, containsPii: true);
                $session->forceFill(['original_media_id' => $media->id])->save();

                return $session;
            });
        } finally {
            @unlink($tmp);
        }
    }
}
