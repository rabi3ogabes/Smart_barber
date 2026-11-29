<?php

namespace App\Modules\Billing\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $invoice_id
 * @property int $salon_id
 * @property string $method
 * @property string|null $provider
 * @property string|null $provider_ref
 * @property string|null $checkout_url
 * @property int $amount
 * @property string $currency
 * @property string $status
 * @property string|null $note
 * @property int|null $recorded_by
 * @property Carbon|null $succeeded_at
 */
class PlatformPayment extends Model
{
    /** Written by Billing only, never from request input; created with forceCreate. */
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['succeeded_at' => 'datetime', 'amount' => 'integer'];
    }
}
