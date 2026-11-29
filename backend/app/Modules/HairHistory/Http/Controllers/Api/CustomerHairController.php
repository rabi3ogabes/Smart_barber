<?php

namespace App\Modules\HairHistory\Http\Controllers\Api;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Customer\Models\Customer;
use App\Modules\HairHistory\Actions\RecordPhotoConsent;
use App\Modules\HairHistory\Actions\SameAsLastTime;
use App\Modules\HairHistory\Actions\ToggleFavouriteStyle;
use App\Modules\HairHistory\Models\FavouriteStyle;
use App\Modules\HairHistory\Models\HaircutStyle;
use App\Modules\HairHistory\Models\HairHistory;
use App\Modules\HairHistory\Models\PhotoConsent;
use App\Modules\HairHistory\Support\HistoryPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The customer's haircut history at one salon (`?salon=` slug or id): visit timeline and detail with
 * consented photos (signed, short-lived), favourite styles, photo consent for this salon, and
 * "Same as last time". The salon profile is found through the signed-in account only; private
 * staff notes are never sent.
 *
 * @group Customer hair history
 */
final class CustomerHairController
{
    public function index(Request $request): JsonResponse
    {
        return $this->inSalon($request, function (?Customer $customer) {
            if ($customer === null) {
                return ApiResponse::success([], meta: ['next_cursor' => null]);
            }
            $rows = HairHistory::query()->with(['hairStyle', 'beardStyle', 'barber', 'booking.items', 'photos.media'])
                ->where('customer_id', $customer->id)->latest('created_at')->latest('id')->cursorPaginate(20);

            return ApiResponse::success(collect($rows->items())->map(fn (HairHistory $h) => HistoryPresenter::forCustomer($h))->all(), meta: ['next_cursor' => $rows->nextCursor()?->encode()]);
        });
    }

    public function show(Request $request, string $history): JsonResponse
    {
        return $this->inSalon($request, function (?Customer $customer) use ($history) {
            $row = $customer === null ? null : HairHistory::query()->with(['hairStyle', 'beardStyle', 'barber', 'booking.items', 'photos.media'])
                ->where('customer_id', $customer->id)->where('public_id', $history)->first();

            return ApiResponse::success(HistoryPresenter::forCustomer($row ?? throw new AppException(ErrorCode::NotFound)));
        });
    }

    public function styles(Request $request): JsonResponse
    {
        return $this->inSalon($request, function (?Customer $customer) {
            $favourites = $customer === null ? [] : FavouriteStyle::query()->where('customer_id', $customer->id)->pluck('haircut_style_id')->all();

            return ApiResponse::success(HaircutStyle::query()->where('is_active', true)->orderBy('kind')->orderBy('sort_order')->orderBy('id')->get()
                ->map(fn (HaircutStyle $s) => HistoryPresenter::style($s) + ['favourite' => in_array($s->id, $favourites, true)])->values()->all());
        });
    }

    public function favourite(Request $request, string $style, ToggleFavouriteStyle $toggle): JsonResponse
    {
        $favourite = $request->isMethod('PUT');

        return $this->inSalon($request, function (?Customer $customer) use ($style, $toggle, $favourite) {
            $model = HaircutStyle::query()->where('public_id', $style)->where('is_active', true)->first() ?? throw new AppException(ErrorCode::NotFound);
            $toggle($customer ?? throw new AppException(ErrorCode::NotFound), $model, $favourite);

            return ApiResponse::success(['id' => $model->public_id, 'favourite' => $favourite]);
        });
    }

    public function consent(Request $request): JsonResponse
    {
        return $this->inSalon($request, fn (?Customer $customer) => ApiResponse::success([
            'granted' => $customer !== null && PhotoConsent::currentGrant($customer->id) !== null,
            'policy_version' => PhotoConsent::POLICY_VERSION,
        ]));
    }

    public function updateConsent(Request $request, RecordPhotoConsent $record): JsonResponse
    {
        $data = $request->validate(['granted' => ['required', 'boolean']]);

        $account = $request->user('customer');

        return $this->inSalon($request, function (?Customer $customer) use ($record, $data, $account) {
            $record($customer ?? throw new AppException(ErrorCode::NotFound), (bool) $data['granted'], 'app', $account instanceof CustomerAccount ? $account : null);

            return ApiResponse::success(['granted' => PhotoConsent::currentGrant($customer->id) !== null, 'policy_version' => PhotoConsent::POLICY_VERSION]);
        });
    }

    public function sameAsLastTime(Request $request, SameAsLastTime $same): JsonResponse
    {
        return $this->inSalon($request, fn (?Customer $customer) => ApiResponse::success($same($customer ?? throw new AppException(ErrorCode::NothingToRepeat))));
    }

    /**
     * @param  callable(Customer|null): JsonResponse  $work
     */
    private function inSalon(Request $request, callable $work): JsonResponse
    {
        $account = $request->user('customer');
        if (! $account instanceof CustomerAccount) {
            throw new AppException(ErrorCode::Unauthenticated);
        }
        $key = (string) $request->query('salon', (string) $request->input('salon', ''));
        $salon = Salon::query()->where(fn ($q) => $q->where('slug', $key)->orWhere('public_id', $key))->where('status', '!=', Salon::STATUS_CLOSED)->first()
            ?? throw new AppException(ErrorCode::NotFound);

        return Tenancy::runAs($salon, fn () => $work(Customer::query()->where('customer_account_id', $account->id)->first()));
    }
}
