<?php

namespace App\Modules\Payment\Http\Controllers;

use App\Modules\Payment\Jobs\ProcessGatewayWebhook;
use App\Modules\Payment\Models\GatewayWebhookEvent;
use App\Modules\Payment\Support\Gateways;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Provider webhooks: verify the signature on the raw body, store the event once (unique per provider
 * and event id), answer 200 at once and process it on the `webhooks` queue. A replay of an event
 * already stored answers 200 and does nothing. Bad signatures are stored for audit (under a random id,
 * so they can never block the real event) and answered 401.
 *
 * @group Webhooks
 *
 * @unauthenticated
 */
final class GatewayWebhookController
{
    public function __invoke(Request $request, string $provider): JsonResponse
    {
        $gateway = Gateways::get($provider);
        abort_if($gateway === null, 404);

        $payload = $request->getContent();
        $headers = collect($request->headers->all())->map(fn (array $v) => (string) ($v[0] ?? ''))->all();
        $valid = $gateway->verifyWebhook($payload, $headers);
        $decoded = json_decode($payload, true);

        if (! $valid || ! is_array($decoded)) {
            GatewayWebhookEvent::query()->create([
                'provider' => $provider, 'event_id' => 'invalid:'.Str::ulid(), 'type' => null,
                'signature_valid' => false, 'payload' => is_array($decoded) ? $decoded : ['raw' => mb_substr($payload, 0, 2000)],
            ]);

            return response()->json(['received' => false], 401);
        }

        $webhook = $gateway->parseWebhook($payload);
        try {
            $event = GatewayWebhookEvent::query()->create([
                'provider' => $provider, 'event_id' => $webhook->eventId, 'type' => $webhook->type,
                'signature_valid' => true, 'payload' => $decoded,
            ]);
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                return response()->json(['received' => true, 'duplicate' => true]);
            }
            throw $e;
        }
        ProcessGatewayWebhook::dispatch($event->id);

        return response()->json(['received' => true]);
    }
}
