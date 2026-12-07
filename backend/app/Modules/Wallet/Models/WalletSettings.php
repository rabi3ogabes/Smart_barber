<?php

namespace App\Modules\Wallet\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Platform wallet credentials (Super Admin): the Apple Pass Type ID certificate and the Google
 * Wallet issuer + service account. One row; secrets are encrypted at rest by the casts and never
 * sent back to a browser.
 *
 * @property int $id
 * @property bool $apple_enabled
 * @property string|null $apple_pass_type_id
 * @property string|null $apple_team_id
 * @property string|null $apple_certificate base64 .p12
 * @property string|null $apple_certificate_password
 * @property string|null $apple_wwdr PEM
 * @property bool $google_enabled
 * @property string|null $google_issuer_id
 * @property array<string, mixed>|null $google_service_account
 * @property array<string, mixed>|null $last_check
 */
class WalletSettings extends Model
{
    protected $table = 'wallet_settings';

    protected $fillable = [
        'apple_enabled', 'apple_pass_type_id', 'apple_team_id', 'apple_certificate', 'apple_certificate_password', 'apple_wwdr',
        'google_enabled', 'google_issuer_id', 'google_service_account', 'last_check',
    ];

    protected $hidden = ['apple_certificate', 'apple_certificate_password', 'google_service_account'];

    protected function casts(): array
    {
        return [
            'apple_enabled' => 'boolean',
            'google_enabled' => 'boolean',
            'apple_certificate' => 'encrypted',
            'apple_certificate_password' => 'encrypted',
            'google_service_account' => 'encrypted:array',
            'last_check' => 'array',
        ];
    }

    public static function current(): self
    {
        return self::query()->first() ?? new self(['apple_enabled' => false, 'google_enabled' => false]);
    }
}
