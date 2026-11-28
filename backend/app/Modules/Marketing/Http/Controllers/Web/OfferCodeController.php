<?php

namespace App\Modules\Marketing\Http\Controllers\Web;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Tenancy;
use App\Modules\Catalog\Models\Service;
use App\Modules\Marketing\Actions\OfferCodes;
use App\Modules\Marketing\Models\OfferCode;
use App\Modules\Marketing\Support\CampaignPresenter;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Support\OrderPresenter;
use App\Modules\Pos\Support\PosAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard → Marketing → Offer codes, and applying a code to a sale at the till.
 */
final class OfferCodeController
{
    public function index(): Response
    {
        return Inertia::render('Marketing/OfferCodes', [
            'codes' => OfferCode::query()->latest('id')->get()->map(fn (OfferCode $o) => CampaignPresenter::offer($o))->values(),
            'services' => Service::query()->where('is_active', true)->orderBy('sort_order')->get()->map(fn (Service $s) => ['id' => $s->public_id, 'name' => $s->getTranslations('name')])->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, null);
        $o = OfferCode::query()->create($data);

        return ApiResponse::success(CampaignPresenter::offer($o), status: 201);
    }

    public function update(Request $request, string $code): JsonResponse
    {
        $o = OfferCode::query()->where('public_id', $code)->first() ?? throw new AppException(ErrorCode::NotFound);
        $o->fill($this->validated($request, $o))->save();

        return ApiResponse::success(CampaignPresenter::offer($o));
    }

    /** At the till: apply a code to an open sale. */
    public function apply(Request $request, PosOrder $order, OfferCodes $codes): JsonResponse
    {
        $user = $request->user();
        $user instanceof User || throw new AppException(ErrorCode::Unauthenticated);
        PosAccess::visible($user, $order);
        PosAccess::authorize($user, 'pos.discount.apply', $order->branch_id);
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);

        return ApiResponse::success(OrderPresenter::present($codes->apply($order, $data['code'], $user), $user));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?OfferCode $existing): array
    {
        $d = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('offer_codes', 'code')->where('salon_id', Tenancy::id())->ignore($existing?->id)],
            'calc' => ['required', Rule::in(['fixed', 'percent'])],
            'value' => ['required', 'integer', 'min:1'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'per_customer_limit' => ['required', 'integer', 'min:0', 'max:100'],
            'services' => ['nullable', 'array'],
            'services.*' => ['string', 'size:26'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['boolean'],
        ]);
        if ($d['calc'] === 'percent' && $d['value'] > 10000) {
            throw new AppException(ErrorCode::ValidationFailed, errors: ['value' => [__('validation.max.numeric', ['attribute' => 'value', 'max' => 10000])]]);
        }

        return [
            'code' => mb_strtoupper($d['code']),
            'calc' => $d['calc'],
            'value' => (int) $d['value'],
            'max_uses' => $d['max_uses'] ?? null,
            'per_customer_limit' => (int) $d['per_customer_limit'],
            'service_ids' => empty($d['services']) ? null : Service::query()->whereIn('public_id', $d['services'])->pluck('id')->map(fn ($id) => (int) $id)->all(),
            'starts_at' => $d['starts_at'] ?? null,
            'ends_at' => $d['ends_at'] ?? null,
            'is_active' => (bool) ($d['is_active'] ?? true),
        ];
    }
}
