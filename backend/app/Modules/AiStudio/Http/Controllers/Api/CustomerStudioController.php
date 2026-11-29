<?php

namespace App\Modules\AiStudio\Http\Controllers\Api;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Features\Feature;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\AiStudio\Actions\DeleteSession;
use App\Modules\AiStudio\Actions\RequestGeneration;
use App\Modules\AiStudio\Actions\StartSession;
use App\Modules\AiStudio\Models\Generation;
use App\Modules\AiStudio\Models\Recommendation;
use App\Modules\AiStudio\Models\SavedStyle;
use App\Modules\AiStudio\Models\StudioSession;
use App\Modules\AiStudio\Support\Recommender;
use App\Modules\AiStudio\Support\StudioLimits;
use App\Modules\AiStudio\Support\StudioPresenter;
use App\Modules\AiStudio\Support\Watermark;
use App\Modules\Customer\Actions\FindOrCreateCustomer;
use App\Modules\Customer\Models\Customer;
use App\Modules\HairHistory\Models\HaircutStyle;
use App\Modules\HairHistory\Support\HistoryPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * AI Hair Studio for the customer app, per salon (`salon` = slug or id), gated by the salon's
 * `ai_studio` feature. The customer profile comes from the signed-in account only.
 *
 * @group Customer AI Studio
 */
final class CustomerStudioController
{
    public const LENGTHS = ['short', 'medium', 'long'];

    public const FADES = ['none', 'low', 'mid', 'high', 'skin'];

    public const COLOURS = ['natural', 'black', 'dark_brown', 'light_brown', 'grey'];

    public function overview(Request $request): JsonResponse
    {
        return $this->inSalon($request, function (Salon $salon, ?Customer $customer) {
            $sessions = $customer === null ? collect() : StudioSession::query()->with('originalPhoto')->where('customer_id', $customer->id)->where('status', 'active')->latest('id')->limit(5)->get();
            $saved = $customer === null ? collect() : SavedStyle::query()->with(['generation.session.originalPhoto', 'generation.result', 'generation.hairStyle'])
                ->where('customer_id', $customer->id)->latest('id')->limit(20)->get();

            return ApiResponse::success([
                'usage' => self::customerUsage($salon, $customer),
                'retention_days' => StudioLimits::retentionDays($salon),
                'sessions' => $sessions->map(fn (StudioSession $s) => StudioPresenter::session($s))->values()->all(),
                'saved' => $saved->filter(fn (SavedStyle $s) => $s->generation !== null)->map(fn (SavedStyle $s) => StudioPresenter::generation($s->generation, true))->values()->all(),
            ]);
        });
    }

    /** Style pickers: the salon's hair and beard styles, and the length / fade / colour choices. */
    public function options(Request $request): JsonResponse
    {
        return $this->inSalon($request, fn () => ApiResponse::success([
            'hair' => HaircutStyle::query()->where('is_active', true)->where('kind', 'hair')->orderBy('sort_order')->orderBy('id')->get()->map(fn ($s) => HistoryPresenter::style($s))->values()->all(),
            'beard' => HaircutStyle::query()->where('is_active', true)->where('kind', 'beard')->orderBy('sort_order')->orderBy('id')->get()->map(fn ($s) => HistoryPresenter::style($s))->values()->all(),
            'lengths' => self::LENGTHS,
            'fades' => self::FADES,
            'colours' => self::COLOURS,
        ]));
    }

    public function startSession(Request $request, StartSession $start, FindOrCreateCustomer $find): JsonResponse
    {
        $request->validate(['photo' => ['required', 'file', 'mimes:jpeg,jpg,png,webp', 'max:8192']]);

        return $this->inSalon($request, function (Salon $salon, ?Customer $customer, CustomerAccount $account) use ($request, $start, $find) {
            $customer ??= $find($account->phone, $account->name ?? '', 'app', $account);

            return ApiResponse::success(StudioPresenter::session($start($salon, $customer, $request->file('photo'))->load('originalPhoto')), status: 201);
        });
    }

    public function deleteSession(Request $request, string $session, DeleteSession $delete): JsonResponse
    {
        return $this->inSalon($request, function (Salon $salon, ?Customer $customer) use ($session, $delete) {
            $delete($this->ownSession($customer, $session));

            return ApiResponse::success(['deleted' => true]);
        });
    }

    public function generate(Request $request, string $session, RequestGeneration $request_): JsonResponse
    {
        $data = $request->validate([
            'hairstyle' => ['nullable', 'string', 'size:26'],
            'beard' => ['nullable', 'string', 'size:26'],
            'length' => ['nullable', Rule::in(self::LENGTHS)],
            'fade' => ['nullable', Rule::in(self::FADES)],
            'colour' => ['nullable', Rule::in(self::COLOURS)],
        ]);
        if (array_filter($data) === []) {
            throw new AppException(ErrorCode::ValidationFailed, errors: ['hairstyle' => [__('validation.required', ['attribute' => 'hairstyle'])]]);
        }

        return $this->inSalon($request, function (Salon $salon, ?Customer $customer) use ($session, $request_, $data) {
            $model = $this->ownSession($customer, $session);
            $generation = $request_($salon, $customer ?? throw new AppException(ErrorCode::NotFound), $model, $data);

            return ApiResponse::success(StudioPresenter::generation($generation->load(['session.originalPhoto', 'hairStyle'])), status: 202);
        });
    }

    public function generation(Request $request, string $generation): JsonResponse
    {
        return $this->inSalon($request, function (Salon $salon, ?Customer $customer) use ($generation) {
            $g = $this->ownGeneration($customer, $generation);
            $saved = SavedStyle::query()->where('generation_id', $g->id)->exists();

            return ApiResponse::success(StudioPresenter::generation($g, $saved));
        });
    }

    public function save(Request $request, string $generation): JsonResponse
    {
        $save = $request->isMethod('POST');

        return $this->inSalon($request, function (Salon $salon, ?Customer $customer) use ($generation, $save) {
            $g = $this->ownGeneration($customer, $generation);
            if ($g->status !== Generation::SUCCEEDED) {
                throw new AppException(ErrorCode::AiGenerationNotReady);
            }
            if ($save) {
                SavedStyle::query()->firstOrCreate(['customer_id' => $g->customer_id, 'generation_id' => $g->id]);
            } else {
                SavedStyle::query()->where('generation_id', $g->id)->delete();
            }

            return ApiResponse::success(StudioPresenter::generation($g, $save));
        });
    }

    /** A watermarked copy to share (the stored result is untouched). */
    public function share(Request $request, string $generation): Response
    {
        return $this->inSalon($request, function (Salon $salon, ?Customer $customer) use ($generation) {
            $g = $this->ownGeneration($customer, $generation);
            if ($g->status !== Generation::SUCCEEDED || $g->result === null) {
                throw new AppException(ErrorCode::AiGenerationNotReady);
            }
            $label = __('ui.ai.watermark', [], 'en').' · '.$salon->getTranslation('name', 'en');
            $jpeg = Watermark::apply((string) Storage::disk($g->result->disk)->get($g->result->path), $label);

            return response($jpeg, 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store', 'Content-Disposition' => 'inline; filename="smart-barber-preview.jpg"']);
        });
    }

    public function recommend(Request $request, Recommender $recommender): JsonResponse
    {
        $answers = $request->validate([
            'maintenance' => ['required', Rule::in(array_keys(Recommender::LEVELS))],
            'length' => ['required', Rule::in(self::LENGTHS)],
            'vibe' => ['required', Rule::in(['classic', 'modern', 'bold', 'natural'])],
            'session' => ['nullable', 'string', 'size:26'],
        ]);

        return $this->inSalon($request, function (Salon $salon, ?Customer $customer) use ($recommender, $answers) {
            $result = $recommender->recommend($customer->id ?? 0, ['maintenance' => $answers['maintenance'], 'length' => $answers['length'], 'vibe' => $answers['vibe']]);
            if ($customer !== null) {
                Recommendation::query()->create([
                    'customer_id' => $customer->id,
                    'inputs' => $answers,
                    'outputs' => ['top' => $result['top']['style']['id'] ?? null, 'alternatives' => array_map(fn ($a) => $a['style']['id'], $result['alternatives'])],
                    'provider' => 'rules',
                ]);
            }

            return ApiResponse::success($result);
        });
    }

    /**
     * The customer's own daily allowance; the salon's monthly volume is business data, so only
     * whether its quota is reached is shown.
     *
     * @return array{daily_limit: int, daily_used: int, salon_quota_reached: bool}
     */
    private static function customerUsage(Salon $salon, ?Customer $customer): array
    {
        $u = StudioLimits::usage($salon, $customer->id ?? 0);

        return [
            'daily_limit' => $u['daily_limit'],
            'daily_used' => $customer === null ? 0 : $u['daily_used'],
            'salon_quota_reached' => $u['monthly_limit'] > 0 && $u['monthly_used'] >= $u['monthly_limit'],
        ];
    }

    private function ownSession(?Customer $customer, string $id): StudioSession
    {
        return ($customer === null ? null : StudioSession::query()->where('customer_id', $customer->id)->where('public_id', $id)->where('status', 'active')->first())
            ?? throw new AppException(ErrorCode::NotFound);
    }

    private function ownGeneration(?Customer $customer, string $id): Generation
    {
        return ($customer === null ? null : Generation::query()->with(['session.originalPhoto', 'result', 'hairStyle'])->where('customer_id', $customer->id)->where('public_id', $id)
            ->whereHas('session', fn ($q) => $q->where('status', 'active'))->first())
            ?? throw new AppException(ErrorCode::NotFound);
    }

    /**
     * @template T
     *
     * @param  callable(Salon, Customer|null, CustomerAccount): T  $work
     * @return T
     */
    private function inSalon(Request $request, callable $work): mixed
    {
        $account = $request->user('customer');
        if (! $account instanceof CustomerAccount) {
            throw new AppException(ErrorCode::Unauthenticated);
        }
        $key = (string) $request->query('salon', (string) $request->input('salon', ''));
        $salon = Salon::query()->where(fn ($q) => $q->where('slug', $key)->orWhere('public_id', $key))->where('status', '!=', Salon::STATUS_CLOSED)->first()
            ?? throw new AppException(ErrorCode::NotFound);
        if (! Feature::enabled($salon, Feature::AI_STUDIO)) {
            throw new AppException(ErrorCode::FeatureNotAvailable);
        }

        return Tenancy::runAs($salon, fn () => $work($salon, Customer::query()->where('customer_account_id', $account->id)->first(), $account));
    }
}
