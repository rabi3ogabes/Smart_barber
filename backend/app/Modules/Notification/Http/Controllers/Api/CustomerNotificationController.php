<?php

namespace App\Modules\Notification\Http\Controllers\Api;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Features\Feature;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Customer\Models\Customer;
use App\Modules\Notification\Models\InAppNotification;
use App\Modules\Notification\Models\WhatsAppAccount;
use App\Modules\Notification\Support\ConsentLedger;
use App\Modules\Notification\Support\InAppPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The customer app's notification centre and messaging choices for a salon (`salon` = slug or
 * id). Only the signed-in customer's own profile at that salon is read or changed.
 *
 * @group Customer notifications
 */
final class CustomerNotificationController
{
    public function index(Request $request): JsonResponse
    {
        return $this->inSalon($request, function (Salon $salon, ?Customer $c) {
            if ($c === null) {
                return ApiResponse::success([], meta: ['next_cursor' => null, 'unread' => 0]);
            }
            $page = $this->mine($c)->latest('id')->cursorPaginate(20);

            return ApiResponse::success(
                collect($page->items())->map(fn (InAppNotification $n) => InAppPresenter::present($n))->all(),
                meta: ['next_cursor' => $page->nextCursor()?->encode(), 'unread' => $this->mine($c)->whereNull('read_at')->count()],
            );
        });
    }

    public function unread(Request $request): JsonResponse
    {
        return $this->inSalon($request, fn (Salon $s, ?Customer $c) => ApiResponse::success(['unread' => $c === null ? 0 : $this->mine($c)->whereNull('read_at')->count()]));
    }

    public function read(Request $request, string $notification): JsonResponse
    {
        return $this->inSalon($request, function (Salon $s, ?Customer $c) use ($notification) {
            $n = $c === null ? null : $this->mine($c)->where('public_id', $notification)->first();
            if ($n === null) {
                throw new AppException(ErrorCode::NotFound);
            }
            $n->read_at ??= now();
            $n->save();

            return ApiResponse::success(InAppPresenter::present($n));
        });
    }

    public function readAll(Request $request): JsonResponse
    {
        return $this->inSalon($request, function (Salon $s, ?Customer $c) {
            $count = $c === null ? 0 : $this->mine($c)->whereNull('read_at')->update(['read_at' => now()]);

            return ApiResponse::success(['marked' => $count]);
        });
    }

    /** My messaging choices at this salon (WhatsApp and SMS need an opt-in, ADR-016). */
    public function consents(Request $request): JsonResponse
    {
        return $this->inSalon($request, fn (Salon $s, ?Customer $c) => ApiResponse::success(self::choices($s, $c)));
    }

    public function updateConsents(Request $request): JsonResponse
    {
        $data = $request->validate([
            'whatsapp_updates' => ['sometimes', 'boolean'],
            'whatsapp_offers' => ['sometimes', 'boolean'],
            'sms_offers' => ['sometimes', 'boolean'],
        ]);

        return $this->inSalon($request, function (Salon $s, ?Customer $c, CustomerAccount $account) use ($data) {
            if ($c === null) {
                throw new AppException(ErrorCode::NotFound);
            }
            $current = self::choices($s, $c);
            foreach (['whatsapp_updates' => ['whatsapp', 'all'], 'whatsapp_offers' => ['whatsapp', 'marketing'], 'sms_offers' => ['sms', 'marketing']] as $key => [$channel, $scope]) {
                if (array_key_exists($key, $data) && (bool) $data[$key] !== $current[$key]) {
                    ConsentLedger::record($c, $channel, $scope, (bool) $data[$key], 'app', $account);
                }
            }

            return ApiResponse::success(self::choices($s, $c));
        });
    }

    /**
     * @return array{whatsapp_available: bool, whatsapp_updates: bool, whatsapp_offers: bool, sms_offers: bool}
     */
    private static function choices(Salon $salon, ?Customer $c): array
    {
        $id = $c->id ?? 0;

        return [
            'whatsapp_available' => Feature::enabled($salon, Feature::WHATSAPP) && WhatsAppAccount::query()->where('status', 'active')->exists(),
            'whatsapp_updates' => ConsentLedger::latest($id, 'whatsapp', 'all') === true,
            'whatsapp_offers' => ConsentLedger::allowsMarketing($id, 'whatsapp'),
            'sms_offers' => ConsentLedger::allowsMarketing($id, 'sms'),
        ];
    }

    /** @return Builder<InAppNotification> */
    private function mine(Customer $c): Builder
    {
        return InAppNotification::query()->where('notifiable_type', $c->getMorphClass())->where('notifiable_id', $c->id);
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

        return Tenancy::runAs($salon, fn () => $work($salon, Customer::query()->where('customer_account_id', $account->id)->first(), $account));
    }
}
