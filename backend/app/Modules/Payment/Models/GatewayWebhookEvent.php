<?php

namespace App\Modules\Payment\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Raw provider webhook, stored before processing (risks.md #5). Unique per (provider, event id):
 * a replayed delivery finds the row and is not processed twice. `salon_id` is set once the payment
 * it refers to is found, so the row is not tenant-scoped.
 *
 * @property int $id
 * @property int|null $salon_id
 * @property string $provider
 * @property string $event_id
 * @property string|null $type
 * @property bool $signature_valid
 * @property array<string, mixed> $payload
 * @property Carbon|null $processed_at
 * @property string|null $error
 */
class GatewayWebhookEvent extends Model
{
    protected $fillable = ['provider', 'event_id', 'type', 'signature_valid', 'payload', 'processed_at', 'error'];

    protected function casts(): array
    {
        return ['signature_valid' => 'boolean', 'payload' => 'array', 'processed_at' => 'datetime'];
    }
}
