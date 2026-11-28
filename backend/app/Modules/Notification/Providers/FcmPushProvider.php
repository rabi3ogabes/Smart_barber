<?php

namespace App\Modules\Notification\Providers;

use App\Core\Contracts\PushProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Firebase Cloud Messaging HTTP v1. Authenticates as the project's service account (a signed JWT
 * exchanged for a one-hour access token, cached). Key file path and project id come from config;
 * nothing secret reaches the apps.
 */
final class FcmPushProvider implements PushProvider
{
    public function __construct(private readonly string $projectId, private readonly string $credentialsPath) {}

    public function send(string $fcmToken, string $title, string $body, array $data = []): string
    {
        $res = Http::withToken($this->accessToken())->timeout(10)
            ->post("https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send", [
                'message' => [
                    'token' => $fcmToken,
                    'notification' => ['title' => $title, 'body' => $body],
                    'data' => array_map('strval', $data),
                    'android' => ['priority' => 'high'],
                    'apns' => ['payload' => ['aps' => ['sound' => 'default']]],
                ],
            ]);
        if (! $res->successful()) {
            throw new RuntimeException('FCM '.$res->status().': '.mb_substr($res->body(), 0, 300));
        }

        return (string) $res->json('name');
    }

    private function accessToken(): string
    {
        return Cache::remember('fcm:token:'.$this->projectId, 3000, function () {
            $key = json_decode((string) file_get_contents($this->credentialsPath), true);
            if (! is_array($key) || ! isset($key['client_email'], $key['private_key'])) {
                throw new RuntimeException('FCM credentials unreadable');
            }
            $now = time();
            $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
            $head = $b64((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = $b64((string) json_encode([
                'iss' => $key['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));
            openssl_sign("{$head}.{$claims}", $signature, $key['private_key'], OPENSSL_ALGO_SHA256);
            $res = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => "{$head}.{$claims}.".$b64($signature),
            ]);
            if (! $res->successful()) {
                throw new RuntimeException('FCM auth '.$res->status());
            }

            return (string) $res->json('access_token');
        });
    }
}
