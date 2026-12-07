<?php

namespace App\Modules\Nearby\Http\Controllers\Api;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Features\Feature;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Customer\Models\Customer;
use App\Modules\Nearby\Actions\RecordEntry;
use App\Modules\Nearby\Models\NearbyConsent;
use App\Modules\Nearby\Models\NearbyEvent;
use App\Modules\Nearby\Models\NearbyZone;
use App\Modules\Nearby\Support\NearbyLocations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Customer app → nearby alerts. The app registers the zones as OS geofences only after the customer
 * opts in, then reports each entry; the server decides whether an alert goes out (RecordEntry).
 * The salon comes from the query, the customer only from the signed-in account.
 *
 * @group Customer nearby alerts
 */
final class CustomerNearbyController
{
    public function show(Request $request): JsonResponse
    {
        [$salon, $account] = $this->context($request);

        return Tenancy::runAs($salon, function () use ($salon, $account) {
            $customer = Customer::query()->where('customer_account_id', $account->id)->first();
            $consent = $customer === null ? null : NearbyConsent::query()->where('customer_id', $customer->id)->first();
            $zones = NearbyLocations::forSalon($salon->id);

            return ApiResponse::success([
                'available' => $zones !== [],
                'consent' => (bool) $consent?->granted,
                'zones' => $consent?->granted ? array_map(fn (array $z) => ['id' => $z['id'], 'lat' => $z['lat'], 'lng' => $z['lng'], 'radius_m' => $z['radius_m']], $zones) : [],
            ]);
        });
    }

    public function consent(Request $request): JsonResponse
    {
        [$salon, $account] = $this->context($request);
        $data = $request->validate(['granted' => ['required', 'boolean'], 'platform' => ['nullable', 'in:ios,android']]);

        return Tenancy::runAs($salon, function () use ($salon, $account, $data) {
            if ($data['granted'] && ! Feature::enabled($salon, Feature::NEARBY_ALERTS)) {
                throw new AppException(ErrorCode::NearbyNotAvailable);
            }
            $customer = Customer::query()->where('customer_account_id', $account->id)->first() ?? throw new AppException(ErrorCode::NotFound);
            $consent = NearbyConsent::query()->firstOrNew(['customer_id' => $customer->id]);
            $consent->fill([
                'granted' => (bool) $data['granted'],
                'platform' => $data['platform'] ?? $consent->platform,
                'granted_at' => $data['granted'] ? now() : $consent->granted_at,
                'revoked_at' => $data['granted'] ? null : now(),
            ])->save();
            $zones = $consent->granted ? NearbyLocations::forSalon($salon->id) : [];

            return ApiResponse::success([
                'available' => $zones !== [] || ! $consent->granted,
                'consent' => $consent->granted,
                'zones' => array_map(fn (array $z) => ['id' => $z['id'], 'lat' => $z['lat'], 'lng' => $z['lng'], 'radius_m' => $z['radius_m']], $zones),
            ]);
        });
    }

    public function entry(Request $request, RecordEntry $record): JsonResponse
    {
        [$salon, $account] = $this->context($request);
        $data = $request->validate([
            'zone' => ['required', 'string', 'size:26'],
            'event_id' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9\-_]+$/'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        return Tenancy::runAs($salon, function () use ($account, $data, $record) {
            $customer = Customer::query()->where('customer_account_id', $account->id)->first() ?? throw new AppException(ErrorCode::NotFound);
            $zone = NearbyZone::query()->with('branch')->where('public_id', $data['zone'])->first() ?? throw new AppException(ErrorCode::NotFound);
            $event = $record($customer, $zone, $data['event_id'], isset($data['lat']) ? (float) $data['lat'] : null, isset($data['lng']) ? (float) $data['lng'] : null);

            // The decision reason stays on the server: the app only needs to know it was handled.
            return ApiResponse::success(['id' => (string) $event->id, 'notified' => $event->decision === NearbyEvent::SENT]);
        });
    }

    /** The customer tapped the alert (attribution only). */
    public function opened(Request $request, string $event): JsonResponse
    {
        [$salon, $account] = $this->context($request);

        return Tenancy::runAs($salon, function () use ($account, $event) {
            $customer = Customer::query()->where('customer_account_id', $account->id)->first() ?? throw new AppException(ErrorCode::NotFound);
            NearbyEvent::query()->where('customer_id', $customer->id)->where('id', (int) $event)->where('decision', NearbyEvent::SENT)
                ->whereNull('opened_at')->update(['opened_at' => now()]);

            return ApiResponse::success(['ok' => true]);
        });
    }

    /** @return array{0: Salon, 1: CustomerAccount} */
    private function context(Request $request): array
    {
        $account = $request->user('customer');
        if (! $account instanceof CustomerAccount) {
            throw new AppException(ErrorCode::Unauthenticated);
        }
        $key = (string) $request->query('salon', (string) $request->input('salon'));
        $salon = Salon::query()->where(fn ($q) => $q->where('slug', $key)->orWhere('public_id', $key))->where('status', '!=', Salon::STATUS_CLOSED)->first()
            ?? throw new AppException(ErrorCode::NotFound);

        return [$salon, $account];
    }
}
