<?php

namespace App\Modules\Notification\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A customer's WhatsApp identity at a salon and when they last wrote to us (the 24-hour
 * customer-service window in which free-form replies are allowed).
 *
 * @property int $id
 * @property int $customer_id
 * @property string $wa_id
 * @property Carbon|null $last_inbound_at
 */
class WhatsAppContact extends Model
{
    use BelongsToSalon;

    protected $table = 'whatsapp_contacts';

    protected $fillable = ['customer_id', 'wa_id', 'last_inbound_at'];

    protected function casts(): array
    {
        return ['last_inbound_at' => 'datetime'];
    }

    public function windowOpen(?Carbon $now = null): bool
    {
        return $this->last_inbound_at !== null && $this->last_inbound_at->greaterThan(($now ?? now())->copy()->subHours(24));
    }
}
