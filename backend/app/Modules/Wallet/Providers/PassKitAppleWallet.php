<?php

namespace App\Modules\Wallet\Providers;

use App\Modules\Nearby\Support\NearbyLocations;
use App\Modules\Wallet\Contracts\AppleWallet;
use App\Modules\Wallet\Models\WalletPass;
use App\Modules\Wallet\Models\WalletRegistration;
use App\Modules\Wallet\Models\WalletSettings;
use App\Modules\Wallet\Support\CardDesign;
use App\Modules\Wallet\Support\CardImages;
use App\Modules\Wallet\Support\PassView;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use OpenSSLAsymmetricKey;
use OpenSSLCertificate;
use RuntimeException;
use ZipArchive;

/**
 * Apple Wallet store cards: pass.json + images, a SHA-1 manifest and a detached PKCS#7 signature
 * made with the platform's Pass Type ID certificate. Installed passes register with the PassKit
 * web service (/wallet/v1); when a card changes we send an empty APNs push and the device fetches
 * the new pass. Only ever called from queued jobs or the download endpoint (rule 9).
 */
final class PassKitAppleWallet implements AppleWallet
{
    public const APNS_HOST = 'https://api.push.apple.com';

    public function __construct(private readonly CardImages $images) {}

    public function settings(): WalletSettings
    {
        return WalletSettings::current();
    }

    public function enabled(): bool
    {
        $s = $this->settings();

        return $s->exists && $s->apple_enabled && filled($s->apple_pass_type_id) && filled($s->apple_team_id) && filled($s->apple_certificate);
    }

    public function passTypeId(): string
    {
        return (string) $this->settings()->apple_pass_type_id;
    }

    /** @return array<string, mixed> */
    public function passJson(PassView $v): array
    {
        $l = $v->locale;
        $d = $v->design;
        $rgb = fn (string $hex): string => 'rgb('.implode(',', CardDesign::rgb($hex)).')';
        $ready = count($v->rewards);
        $back = [
            ['key' => 'how', 'label' => __('wallet.how_title', [], $l), 'value' => __('wallet.how_body', ['count' => $v->required, 'reward' => $v->rewardLabel], $l)],
            ['key' => 'visits', 'label' => __('wallet.visits', [], $l), 'value' => (string) $v->visits],
        ];
        if ($v->terms !== null) {
            $back[] = ['key' => 'terms', 'label' => __('wallet.terms', [], $l), 'value' => $v->terms];
        }
        $back[] = ['key' => 'link', 'label' => $v->salonName(), 'value' => $v->pass->url(), 'attributedValue' => '<a href="'.e($v->pass->url()).'">'.e(__('wallet.open_card', [], $l)).'</a>'];

        $auxiliary = [];
        if ($ready > 0) {
            $auxiliary[] = ['key' => 'ready', 'label' => mb_strtoupper(trans_choice('wallet.rewards_ready', $ready, ['count' => $ready], $l)), 'value' => $v->rewardLabel, 'changeMessage' => '%@'];
        } elseif ($d['show_reward']) {
            $auxiliary[] = ['key' => 'reward', 'label' => mb_strtoupper(__('wallet.next_reward', [], $l)), 'value' => $v->rewardLabel];
        }
        if ($d['show_visits']) {
            $auxiliary[] = ['key' => 'visits_front', 'label' => mb_strtoupper(__('wallet.visits', [], $l)), 'value' => $v->visits, 'textAlignment' => 'PKTextAlignmentRight'];
        }

        $pass = [
            'formatVersion' => 1,
            'passTypeIdentifier' => $this->passTypeId(),
            'teamIdentifier' => (string) $this->settings()->apple_team_id,
            'serialNumber' => $v->pass->serial,
            'authenticationToken' => $v->pass->auth_token,
            'webServiceURL' => rtrim((string) config('app.url'), '/').'/api/v1/wallet',
            'organizationName' => Str::limit($v->salonName(), 60, ''),
            'description' => Str::limit($v->salonName().' · '.$v->programName(), 120, ''),
            'logoText' => $this->images->logo($d, $v->salon, 160, 50) === null ? Str::limit((string) ($d['wordmark'] ?? $v->salonName()), 24, '') : null,
            'backgroundColor' => $rgb((string) $d['background']),
            'foregroundColor' => $rgb((string) $d['text']),
            'labelColor' => $rgb((string) $d['accent']),
            'sharingProhibited' => true,
            'voided' => ! $v->active,
            'barcodes' => [[
                'format' => 'PKBarcodeFormatQR', 'message' => $v->pass->url(), 'messageEncoding' => 'iso-8859-1', 'altText' => $v->pass->formattedCode(),
            ]],
            'locations' => $this->locations($v),
            'storeCard' => [
                'headerFields' => [[
                    'key' => 'stamps', 'label' => mb_strtoupper((string) $d['label_stamps'][$l]), 'value' => $v->stamps.'/'.$v->required,
                    'changeMessage' => __('wallet.change_stamps', [], $l), 'textAlignment' => 'PKTextAlignmentRight',
                ]],
                'secondaryFields' => [['key' => 'name', 'label' => mb_strtoupper((string) $d['label_name'][$l]), 'value' => $v->customerName]],
                'auxiliaryFields' => $auxiliary,
                'backFields' => $back,
            ],
        ];

        return array_filter($pass, fn ($value) => $value !== null && $value !== []);
    }

    public function build(WalletPass $pass): string
    {
        $v = PassView::for($pass);
        $d = $v->design;
        $files = [
            'pass.json' => (string) json_encode($this->passJson($v), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'icon.png' => $this->images->icon($d, $v->salon, 29),
            'icon@2x.png' => $this->images->icon($d, $v->salon, 58),
            'icon@3x.png' => $this->images->icon($d, $v->salon, 87),
            'strip.png' => $this->images->strip($d, $v->stamps, $v->required, 375, 123),
            'strip@2x.png' => $this->images->strip($d, $v->stamps, $v->required, 750, 246),
            'strip@3x.png' => $this->images->strip($d, $v->stamps, $v->required, 1125, 369),
        ];
        $logo = $this->images->logo($d, $v->salon, 160, 50);
        if ($logo !== null) {
            $files['logo.png'] = $logo;
            $files['logo@2x.png'] = (string) $this->images->logo($d, $v->salon, 320, 100);
            $files['logo@3x.png'] = (string) $this->images->logo($d, $v->salon, 480, 150);
        }
        $manifest = (string) json_encode(array_map('sha1', $files), JSON_UNESCAPED_SLASHES);
        $files['manifest.json'] = $manifest;
        $files['signature'] = $this->sign($manifest);

        $zipPath = (string) tempnam(sys_get_temp_dir(), 'pkpass');
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::OVERWRITE);
        foreach ($files as $name => $bytes) {
            $zip->addFromString($name, $bytes);
        }
        $zip->close();
        $out = (string) file_get_contents($zipPath);
        @unlink($zipPath);

        return $out;
    }

    /** Detached DER PKCS#7 signature of the manifest, including Apple's WWDR intermediate. */
    public function sign(string $manifest): string
    {
        [$cert, $key] = $this->credentials();
        $dir = $this->tempDir();
        try {
            file_put_contents("$dir/manifest", $manifest);
            $wwdr = $this->settings()->apple_wwdr;
            if (filled($wwdr)) {
                file_put_contents("$dir/wwdr.pem", $this->toPem((string) $wwdr));
                $ok = openssl_pkcs7_sign("$dir/manifest", "$dir/signature", $cert, $key, [], PKCS7_BINARY | PKCS7_DETACHED, "$dir/wwdr.pem");
            } else {
                $ok = openssl_pkcs7_sign("$dir/manifest", "$dir/signature", $cert, $key, [], PKCS7_BINARY | PKCS7_DETACHED);
            }
            if (! $ok) {
                throw new RuntimeException('Pass signing failed.');
            }
            $smime = (string) file_get_contents("$dir/signature");
            if (preg_match('/filename="?smime\.p7s"?\s*\R\R(.+?)\R\R/s', $smime, $m) !== 1) {
                throw new RuntimeException('Unexpected signature format.');
            }

            return (string) base64_decode((string) preg_replace('/\s+/', '', $m[1]));
        } finally {
            $this->cleanup($dir);
        }
    }

    /** @return array{0: OpenSSLCertificate|string, 1: OpenSSLAsymmetricKey|string} */
    public function credentials(): array
    {
        $s = $this->settings();
        $p12 = base64_decode((string) $s->apple_certificate, true);
        $certs = [];
        if ($p12 === false || ! openssl_pkcs12_read($p12, $certs, (string) $s->apple_certificate_password)) {
            throw new RuntimeException('The Apple certificate could not be opened: check the password, or re-export the .p12 with modern encryption.');
        }

        return [$certs['cert'], $certs['pkey']];
    }

    public function check(): array
    {
        if (! $this->enabled()) {
            return ['ok' => false, 'message' => 'not_configured', 'details' => []];
        }
        try {
            [$cert] = $this->credentials();
            $info = openssl_x509_parse($cert) ?: [];
            $uid = $info['subject']['UID'] ?? null;
            $expires = isset($info['validTo_time_t']) ? Carbon::createFromTimestamp((int) $info['validTo_time_t']) : null;
            $this->sign('{}');
            $matches = $uid === null || $uid === $this->passTypeId();

            return [
                'ok' => $matches && ($expires === null || $expires->isFuture()),
                'message' => ! $matches ? 'pass_type_mismatch' : ($expires !== null && $expires->isPast() ? 'certificate_expired' : 'ok'),
                'details' => ['uid' => $uid, 'team' => $info['subject']['OU'] ?? null, 'expires_at' => $expires?->toIso8601ZuluString()],
            ];
        } catch (RuntimeException $e) {
            return ['ok' => false, 'message' => 'certificate_unreadable', 'details' => ['error' => $e->getMessage()]];
        }
    }

    public function push(WalletPass $pass): int
    {
        $tokens = WalletRegistration::query()->where('wallet_pass_id', $pass->id)->where('pass_type_id', $this->passTypeId())->pluck('push_token')->unique();
        if ($tokens->isEmpty() || ! $this->enabled()) {
            return 0;
        }
        [$cert, $key] = $this->credentials();
        $dir = $this->tempDir();
        $sent = 0;
        try {
            openssl_x509_export($cert, $certPem);
            openssl_pkey_export($key, $keyPem);
            file_put_contents("$dir/cert.pem", $certPem);
            file_put_contents("$dir/key.pem", $keyPem);
            foreach ($tokens as $token) {
                $response = Http::withOptions(['cert' => "$dir/cert.pem", 'ssl_key' => "$dir/key.pem", 'version' => 2.0])
                    ->withHeaders(['apns-topic' => $this->passTypeId(), 'apns-push-type' => 'background', 'apns-priority' => '5'])
                    ->timeout(10)->withBody('{}', 'application/json')
                    ->post(self::APNS_HOST.'/3/device/'.$token);
                if ($response->status() === 410 || ($response->status() === 400 && $response->json('reason') === 'BadDeviceToken')) {
                    WalletRegistration::query()->where('push_token', $token)->delete();
                } elseif ($response->successful()) {
                    $sent++;
                }
            }
        } finally {
            $this->cleanup($dir);
        }

        return $sent;
    }

    /**
     * Branch locations with an active nearby zone: iPhone shows the card on the lock screen there.
     * Apple allows at most 10.
     *
     * @return list<array{latitude: float, longitude: float, relevantText: string}>
     */
    private function locations(PassView $v): array
    {
        $out = [];
        foreach (NearbyLocations::forSalon($v->salon->id) as $zone) {
            $out[] = ['latitude' => $zone['lat'], 'longitude' => $zone['lng'], 'relevantText' => Str::limit($zone['title'][$v->locale] ?? $v->salonName(), 60, '')];
        }

        return array_slice($out, 0, 10);
    }

    private function toPem(string $cert): string
    {
        if (str_contains($cert, '-----BEGIN CERTIFICATE-----')) {
            return $cert;
        }
        $der = base64_decode($cert, true);

        return "-----BEGIN CERTIFICATE-----\n".chunk_split(base64_encode($der !== false ? $der : $cert), 64, "\n")."-----END CERTIFICATE-----\n";
    }

    private function tempDir(): string
    {
        $dir = storage_path('app/private/tmp/pkpass-'.Str::random(16));
        mkdir($dir, 0700, true);

        return $dir;
    }

    private function cleanup(string $dir): void
    {
        foreach (glob($dir.'/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($dir);
    }
}
