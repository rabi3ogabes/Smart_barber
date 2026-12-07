<?php

namespace Tests\Support;

use App\Core\Features\Feature;
use App\Core\Identity\Models\CustomerAccount;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Wallet\Actions\IssuePass;
use App\Modules\Wallet\Actions\SaveCardDesign;
use App\Modules\Wallet\Models\WalletCardDesign;
use App\Modules\Wallet\Models\WalletPass;
use App\Modules\Wallet\Models\WalletSettings;
use Tests\TestCase;

/**
 * A salon with loyalty + the wallet add-on, a 5-stamp punch card with a saved wallet design, and
 * the fixture customer linked to an app account.
 */
final class WalletFixture
{
    public PerksFixture $perks;

    public LoyaltyProgram $card;

    public WalletCardDesign $design;

    public CustomerAccount $account;

    public static function make(TestCase $test, string $slug = 'salon-a', bool $wallet = true): self
    {
        $f = new self;
        $f->perks = PerksFixture::make($test, $slug);
        if ($wallet) {
            Feature::enable($f->perks->p->b->salon, Feature::WALLET_CARDS);
        }
        $f->card = $f->perks->punchCard();
        $f->design = $f->run(fn () => app(SaveCardDesign::class)($f->card, ['preset' => 'noir_gold', 'icon' => 'razor'], ['en' => 'One stamp per visit.'], true));
        $phone = $slug === 'salon-a' ? '+97455000001' : '+97455000002';
        $f->account = CustomerAccount::query()->firstOrCreate(['phone' => $phone], ['name' => 'Ali', 'locale' => 'en']);
        $f->run(fn () => $f->perks->p->b->customer->forceFill(['customer_account_id' => $f->account->id, 'phone' => $phone])->save());

        return $f;
    }

    public function pass(): WalletPass
    {
        return $this->run(fn () => app(IssuePass::class)($this->perks->p->b->customer));
    }

    /**
     * @template T
     *
     * @param  callable(): T  $fn
     * @return T
     */
    public function run(callable $fn): mixed
    {
        return $this->perks->p->run($fn);
    }

    /** A self-signed "Pass Type ID" certificate as Apple would issue it (the UID is the pass type). */
    public static function appleSettings(string $passType = 'pass.app.smartbarber.card'): WalletSettings
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $csr = openssl_csr_new(['commonName' => 'Pass Type ID: '.$passType, 'UID' => $passType, 'organizationalUnitName' => 'TEAM123456'], $key);
        $cert = openssl_csr_sign($csr, null, $key, 365);
        openssl_pkcs12_export($cert, $p12, $key, 'secret');

        $s = WalletSettings::current();
        $s->fill([
            'apple_enabled' => true, 'apple_pass_type_id' => $passType, 'apple_team_id' => 'TEAM123456',
            'apple_certificate' => base64_encode($p12), 'apple_certificate_password' => 'secret',
        ])->save();

        return $s;
    }

    public static function googleSettings(): WalletSettings
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $pem);
        $s = WalletSettings::current();
        $s->fill([
            'google_enabled' => true, 'google_issuer_id' => '3388000000012345678',
            'google_service_account' => ['client_email' => 'wallet@sb.iam.gserviceaccount.com', 'private_key' => $pem, 'private_key_id' => 'k1'],
        ])->save();

        return $s;
    }
}
