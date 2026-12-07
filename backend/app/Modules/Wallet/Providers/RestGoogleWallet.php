<?php

namespace App\Modules\Wallet\Providers;

use App\Modules\Nearby\Support\NearbyLocations;
use App\Modules\Wallet\Contracts\GoogleWallet;
use App\Modules\Wallet\Models\WalletPass;
use App\Modules\Wallet\Models\WalletSettings;
use App\Modules\Wallet\Support\PassView;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Google Wallet loyalty cards. "Add to Google Wallet" is a signed save-JWT carrying the class (one
 * per salon program) and the object (one per customer card); later changes PATCH the object so it
 * updates on the phone. Signed with the platform's service account.
 */
final class RestGoogleWallet implements GoogleWallet
{
    public const API = 'https://walletobjects.googleapis.com/walletobjects/v1';

    public const SCOPE = 'https://www.googleapis.com/auth/wallet_object.issuer';

    public function settings(): WalletSettings
    {
        return WalletSettings::current();
    }

    public function enabled(): bool
    {
        $s = $this->settings();

        return $s->exists && $s->google_enabled && filled($s->google_issuer_id) && filled($s->google_service_account['private_key'] ?? null);
    }

    public function classId(PassView $v): string
    {
        return $this->settings()->google_issuer_id.'.sb_s'.$v->salon->id.'_p'.$v->program->id;
    }

    public function objectId(WalletPass $pass): string
    {
        return $this->settings()->google_issuer_id.'.sb_'.str_replace('-', '', $pass->serial);
    }

    /** @return array<string, mixed> */
    public function classPayload(PassView $v): array
    {
        $name = fn (string $l): string => (string) ($v->program->getTranslation('name', $l, false) ?: $v->program->getTranslation('name', 'en', false));
        $salon = fn (string $l): string => (string) ($v->salon->getTranslation('name', $l, false) ?: $v->salon->getTranslation('name', 'en', false));

        return [
            'id' => $this->classId($v),
            'issuerName' => Str::limit($salon('en'), 20, ''),
            'localizedIssuerName' => $this->localized($salon('en'), $salon('ar')),
            'programName' => Str::limit($name('en'), 20, ''),
            'localizedProgramName' => $this->localized($name('en'), $name('ar')),
            'programLogo' => ['sourceUri' => ['uri' => $this->absolute('/w/'.$v->pass->token.'/icon.png?v='.$v->pass->version)], 'contentDescription' => $this->localized($salon('en'), $salon('ar'))],
            'hexBackgroundColor' => $v->design['background'],
            'reviewStatus' => 'UNDER_REVIEW',
            'multipleDevicesAndHoldersAllowedStatus' => 'ONE_USER_ALL_DEVICES',
            'countryCode' => strtoupper((string) $v->salon->country),
            'locations' => array_map(fn (array $z) => ['latitude' => $z['lat'], 'longitude' => $z['lng']], array_slice(NearbyLocations::forSalon($v->salon->id), 0, 10)),
        ];
    }

    /** @return array<string, mixed> */
    public function objectPayload(PassView $v): array
    {
        $l = $v->locale;
        $ready = count($v->rewards);
        $modules = [
            ['id' => 'reward', 'header' => __('wallet.next_reward', [], $l), 'body' => $v->rewardLabel],
            ['id' => 'visits', 'header' => __('wallet.visits', [], $l), 'body' => (string) $v->visits],
        ];
        if ($ready > 0) {
            array_unshift($modules, ['id' => 'ready', 'header' => trans_choice('wallet.rewards_ready', $ready, ['count' => $ready], $l), 'body' => $v->rewardLabel]);
        }
        if ($v->terms !== null) {
            $modules[] = ['id' => 'terms', 'header' => __('wallet.terms', [], $l), 'body' => Str::limit($v->terms, 500)];
        }

        return [
            'id' => $this->objectId($v->pass),
            'classId' => $this->classId($v),
            'state' => $v->active ? 'ACTIVE' : 'INACTIVE',
            'accountId' => $v->pass->formattedCode(),
            'accountName' => $v->customerName,
            'loyaltyPoints' => ['label' => (string) $v->design['label_stamps'][$l], 'balance' => ['string' => $v->stamps.'/'.$v->required]],
            'barcode' => ['type' => 'QR_CODE', 'value' => $v->pass->url(), 'alternateText' => $v->pass->formattedCode()],
            'heroImage' => ['sourceUri' => ['uri' => $this->absolute('/w/'.$v->pass->token.'/strip.png?for=google&v='.$v->pass->version)]],
            'hexBackgroundColor' => $v->design['background'],
            'textModulesData' => $modules,
            'linksModuleData' => ['uris' => [['uri' => $v->pass->url(), 'description' => __('wallet.open_card', [], $l), 'id' => 'card']]],
        ];
    }

    public function saveUrl(WalletPass $pass): string
    {
        $v = PassView::for($pass);
        $jwt = $this->jwt([
            'iss' => $this->clientEmail(),
            'aud' => 'google',
            'typ' => 'savetowallet',
            'iat' => time(),
            'origins' => [rtrim((string) config('app.url'), '/')],
            'payload' => ['loyaltyClasses' => [$this->classPayload($v)], 'loyaltyObjects' => [$this->objectPayload($v)]],
        ]);
        if ($pass->google_object_id === null) {
            $pass->forceFill(['google_object_id' => $this->objectId($pass)])->saveQuietly();
        }

        return 'https://pay.google.com/gp/v/save/'.$jwt;
    }

    public function update(WalletPass $pass): bool
    {
        if (! $this->enabled() || $pass->google_object_id === null) {
            return false;
        }
        $v = PassView::for($pass);
        $token = $this->accessToken();
        Http::withToken($token)->timeout(15)->patch(self::API.'/loyaltyClass/'.rawurlencode($this->classId($v)), $this->classPayload($v));
        $response = Http::withToken($token)->timeout(15)->patch(self::API.'/loyaltyObject/'.rawurlencode($this->objectId($pass)), $this->objectPayload($v));
        if ($response->status() === 404) {
            return false;
        }
        $response->throw();

        return true;
    }

    public function check(): array
    {
        if (! $this->enabled()) {
            return ['ok' => false, 'message' => 'not_configured', 'details' => []];
        }
        try {
            Cache::forget($this->tokenKey());
            $response = Http::withToken($this->accessToken())->timeout(15)->get(self::API.'/issuer/'.rawurlencode((string) $this->settings()->google_issuer_id));

            return $response->successful()
                ? ['ok' => true, 'message' => 'ok', 'details' => ['issuer' => $response->json('name')]]
                : ['ok' => false, 'message' => 'issuer_rejected', 'details' => ['status' => $response->status()]];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'sign_in_failed', 'details' => ['error' => Str::limit($e->getMessage(), 200)]];
        }
    }

    public function accessToken(): string
    {
        return Cache::remember($this->tokenKey(), now()->addMinutes(50), function (): string {
            $now = time();
            $assertion = $this->jwt(['iss' => $this->clientEmail(), 'scope' => self::SCOPE, 'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $now, 'exp' => $now + 3600]);
            $response = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $assertion,
            ]);
            if (! $response->successful() || ! is_string($response->json('access_token'))) {
                throw new RuntimeException('Google sign-in failed (HTTP '.$response->status().').');
            }

            return (string) $response->json('access_token');
        });
    }

    /** @param array<string, mixed> $claims */
    public function jwt(array $claims): string
    {
        $account = $this->settings()->google_service_account ?? [];
        $key = openssl_pkey_get_private((string) ($account['private_key'] ?? ''));
        if ($key === false) {
            throw new RuntimeException('The Google service account key could not be read.');
        }
        $b64 = fn (string $s): string => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        if (filled($account['private_key_id'] ?? null)) {
            $header['kid'] = (string) $account['private_key_id'];
        }
        $input = $b64((string) json_encode($header)).'.'.$b64((string) json_encode($claims, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        openssl_sign($input, $signature, $key, OPENSSL_ALGO_SHA256);

        return $input.'.'.$b64((string) $signature);
    }

    private function clientEmail(): string
    {
        return (string) ($this->settings()->google_service_account['client_email'] ?? '');
    }

    private function tokenKey(): string
    {
        return 'google-wallet-token:'.sha1($this->clientEmail());
    }

    private function absolute(string $path): string
    {
        return rtrim((string) config('app.url'), '/').$path;
    }

    /** @return array<string, mixed> */
    private function localized(string $en, string $ar): array
    {
        return [
            'defaultValue' => ['language' => 'en', 'value' => $en !== '' ? $en : $ar],
            'translatedValues' => [['language' => 'ar', 'value' => $ar !== '' ? $ar : $en]],
        ];
    }
}
