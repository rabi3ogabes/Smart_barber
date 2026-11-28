<?php

namespace App\Modules\Notification\Http\Controllers\Api;

use App\Modules\Notification\Jobs\ProcessWhatsAppWebhook;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Meta's webhook for the WhatsApp Business Platform. GET verifies the subscription; POST must
 * carry a valid X-Hub-Signature-256 (HMAC-SHA256 of the raw body with the app secret) and is
 * processed on the `webhooks` queue, idempotently (ADR-016).
 */
final class WhatsAppWebhookController
{
    public function verify(Request $request): Response
    {
        $token = (string) config('smartbarber.whatsapp.verify_token');
        $ok = $request->query('hub_mode') === 'subscribe' && $token !== '' && hash_equals($token, (string) $request->query('hub_verify_token'));

        return $ok ? response((string) $request->query('hub_challenge'), 200, ['Content-Type' => 'text/plain']) : response('', 403);
    }

    public function receive(Request $request): Response
    {
        $secret = (string) config('smartbarber.whatsapp.app_secret');
        $raw = $request->getContent();
        $given = (string) $request->header('X-Hub-Signature-256', '');
        if ($secret === '' || ! hash_equals('sha256='.hash_hmac('sha256', $raw, $secret), $given)) {
            return response('', 401);
        }
        $payload = json_decode($raw, true);
        if (is_array($payload)) {
            ProcessWhatsAppWebhook::dispatch($payload);
        }

        return response('', 200);
    }
}
