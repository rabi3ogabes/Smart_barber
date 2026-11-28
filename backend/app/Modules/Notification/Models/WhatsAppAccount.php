<?php

namespace App\Modules\Notification\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * The salon's own WhatsApp Business sender (official Cloud API). The access token is stored
 * encrypted and never sent to the browser.
 *
 * @property int $id
 * @property int $salon_id
 * @property string $provider
 * @property string $waba_id
 * @property string $phone_number_id
 * @property string $display_number
 * @property string $credentials
 * @property string $status
 * @property Carbon|null $templates_synced_at
 */
class WhatsAppAccount extends Model
{
    use BelongsToSalon;

    protected $table = 'whatsapp_accounts';

    protected $fillable = ['provider', 'waba_id', 'phone_number_id', 'display_number', 'credentials', 'status'];

    protected $hidden = ['credentials'];

    protected function casts(): array
    {
        return ['credentials' => 'encrypted', 'templates_synced_at' => 'datetime'];
    }

    /** @return HasMany<WhatsAppTemplate, $this> */
    public function templates(): HasMany
    {
        return $this->hasMany(WhatsAppTemplate::class, 'whatsapp_account_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
