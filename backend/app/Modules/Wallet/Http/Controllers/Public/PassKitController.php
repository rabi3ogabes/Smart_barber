<?php

namespace App\Modules\Wallet\Http\Controllers\Public;

use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Wallet\Contracts\AppleWallet;
use App\Modules\Wallet\Models\WalletPass;
use App\Modules\Wallet\Models\WalletRegistration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Apple's PassKit web service (developer.apple.com → "Wallet Passes web service"), under
 * {app.url}/api/wallet/v1. Devices authenticate each pass with `Authorization: ApplePass <token>`;
 * the token is compared in constant time. Stateless API routes: no session, no CSRF.
 */
final class PassKitController
{
    public function register(Request $request, string $device, string $passType, string $serial, AppleWallet $apple): Response
    {
        $pass = $this->authorized($request, $passType, $serial, $apple);
        if ($pass instanceof Response) {
            return $pass;
        }
        $token = (string) $request->json('pushToken');
        if ($token === '' || strlen($token) > 200 || strlen($device) > 128) {
            return response('', 400);
        }

        return Tenancy::runAs($this->salon($pass), function () use ($pass, $device, $passType, $token) {
            $existing = WalletRegistration::query()->where('wallet_pass_id', $pass->id)->where('device_library_id', $device)->where('pass_type_id', $passType)->first();
            if ($existing !== null) {
                $existing->update(['push_token' => $token]);

                return response('', 200);
            }
            WalletRegistration::query()->create(['wallet_pass_id' => $pass->id, 'device_library_id' => $device, 'push_token' => $token, 'pass_type_id' => $passType]);
            if ($pass->apple_added_at === null) {
                $pass->forceFill(['apple_added_at' => now()])->saveQuietly();
            }

            return response('', 201);
        });
    }

    public function unregister(Request $request, string $device, string $passType, string $serial, AppleWallet $apple): Response
    {
        $pass = $this->authorized($request, $passType, $serial, $apple);
        if ($pass instanceof Response) {
            return $pass;
        }
        Tenancy::runAs($this->salon($pass), fn () => WalletRegistration::query()->where('wallet_pass_id', $pass->id)->where('device_library_id', $device)->where('pass_type_id', $passType)->delete());

        return response('', 200);
    }

    /** Serials of this device's passes that changed since the tag (the tag is a unix timestamp). */
    public function serials(Request $request, string $device, string $passType): JsonResponse|Response
    {
        $since = $request->query('passesUpdatedSince');
        $rows = Tenancy::bypass(fn () => WalletPass::query()
            ->join('wallet_registrations', 'wallet_registrations.wallet_pass_id', '=', 'wallet_passes.id')
            ->where('wallet_registrations.device_library_id', $device)->where('wallet_registrations.pass_type_id', $passType)
            ->when(is_string($since) && ctype_digit($since), fn ($q) => $q->where('wallet_passes.updated_at', '>', Carbon::createFromTimestamp((int) $since)))
            ->get(['wallet_passes.serial', 'wallet_passes.updated_at']));
        if ($rows->isEmpty()) {
            return response('', 204);
        }

        return response()->json([
            'serialNumbers' => $rows->pluck('serial')->values(),
            'lastUpdated' => (string) $rows->max(fn (WalletPass $p) => $p->updated_at->timestamp),
        ]);
    }

    public function pass(Request $request, string $passType, string $serial, AppleWallet $apple): Response
    {
        $pass = $this->authorized($request, $passType, $serial, $apple);
        if ($pass instanceof Response) {
            return $pass;
        }
        $since = $request->header('If-Modified-Since');
        if (is_string($since) && strtotime($since) !== false && $pass->updated_at->timestamp <= strtotime($since)) {
            return response('', 304);
        }
        $bytes = Tenancy::runAs($this->salon($pass), fn () => $apple->build($pass));

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.apple.pkpass',
            'Last-Modified' => $pass->updated_at->toRfc7231String(),
        ]);
    }

    public function log(Request $request): Response
    {
        $logs = $request->json('logs');
        Log::info('PassKit device log', ['logs' => is_array($logs) ? array_slice(array_map(fn ($l) => mb_substr((string) $l, 0, 300), $logs), 0, 20) : []]);

        return response('', 200);
    }

    /**
     * The pass, or the bare status Apple's spec asks for (404 unknown pass type, 401 bad token).
     * Plain responses, not abort(): the API envelope is for our apps, not for Wallet devices.
     */
    private function authorized(Request $request, string $passType, string $serial, AppleWallet $apple): WalletPass|Response
    {
        if (! $apple->enabled() || ! hash_equals((string) $apple->passTypeId(), $passType)) {
            return response('', 404);
        }
        $pass = Tenancy::bypass(fn () => WalletPass::query()->where('serial', $serial)->first());
        $given = (string) preg_replace('/^ApplePass\s+/', '', (string) $request->header('Authorization'));
        if ($pass === null || $given === '' || ! hash_equals($pass->auth_token, $given)) {
            return response('', 401);
        }

        return $pass;
    }

    private function salon(WalletPass $pass): Salon
    {
        return Salon::query()->findOrFail($pass->salon_id);
    }
}
