<?php

namespace App\Modules\AiStudio\Actions;

use App\Core\Contracts\AiImageProvider;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Tenancy\Models\Salon;
use App\Modules\AiStudio\Jobs\GenerateHairstyleJob;
use App\Modules\AiStudio\Models\Generation;
use App\Modules\AiStudio\Models\StudioSession;
use App\Modules\AiStudio\Support\StudioLimits;
use App\Modules\Customer\Models\Customer;
use App\Modules\HairHistory\Models\HaircutStyle;
use Illuminate\Support\Facades\DB;

/**
 * Queues one try-on (never calls the provider in the request, rule 9): limits are checked with the
 * customer row locked, a `queued` generation is written, and GenerateHairstyleJob runs on the `ai`
 * queue after commit. The app polls the generation (and gets a live event when it finishes).
 */
final class RequestGeneration
{
    public const PARAMS = ['hairstyle', 'beard', 'length', 'fade', 'colour'];

    public function __construct(private readonly AiImageProvider $provider) {}

    /**
     * @param  array<string, string|null>  $params  hairstyle (style id), beard (style id), length, fade, colour
     */
    public function __invoke(Salon $salon, Customer $customer, StudioSession $session, array $params): Generation
    {
        if ($session->customer_id !== $customer->id) {
            throw new AppException(ErrorCode::NotFound);
        }
        if (! $session->isUsable()) {
            throw new AppException(ErrorCode::AiSessionExpired);
        }
        if ($this->provider->name() === 'fake' && app()->isProduction()) {
            throw new AppException(ErrorCode::AiStudioUnavailable); // never show a fake "result" to real customers
        }
        $style = isset($params['hairstyle']) ? HaircutStyle::query()->where('public_id', $params['hairstyle'])->where('kind', 'hair')->where('is_active', true)->first() : null;
        if (isset($params['hairstyle']) && $style === null) {
            throw new AppException(ErrorCode::HairStyleInvalid);
        }
        $beard = isset($params['beard']) ? HaircutStyle::query()->where('public_id', $params['beard'])->where('kind', 'beard')->where('is_active', true)->first() : null;
        if (isset($params['beard']) && $beard === null) {
            throw new AppException(ErrorCode::HairStyleInvalid);
        }

        return DB::transaction(function () use ($salon, $customer, $session, $params, $style, $beard) {
            Customer::query()->whereKey($customer->id)->lockForUpdate()->first();
            StudioLimits::assertCanGenerate($salon, $customer->id);
            $generation = Generation::query()->create([
                'session_id' => $session->id,
                'customer_id' => $customer->id,
                'hair_style_id' => $style?->id,
                'params' => [
                    'hairstyle' => $style?->getTranslation('name', 'en'),
                    'beard' => $beard?->getTranslation('name', 'en'),
                    'length' => $params['length'] ?? null,
                    'fade' => $params['fade'] ?? null,
                    'colour' => $params['colour'] ?? null,
                ],
            ]);
            GenerateHairstyleJob::dispatch($generation->id, $salon->id)->afterCommit();

            return $generation;
        });
    }
}
