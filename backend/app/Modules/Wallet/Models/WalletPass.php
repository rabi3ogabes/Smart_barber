<?php

namespace App\Modules\Wallet\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use App\Modules\Customer\Models\Customer;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A customer's wallet card for one punch-card program. It holds identifiers only — the stamps
 * shown on it are always read from the loyalty ledger caches (never a second counter).
 *
 * @property int $id
 * @property string $public_id
 * @property int $salon_id
 * @property int $program_id
 * @property int $customer_id
 * @property string $serial
 * @property string $token
 * @property string $desk_code
 * @property string $auth_token
 * @property int $version
 * @property string|null $google_object_id
 * @property Carbon|null $apple_added_at
 * @property Carbon|null $google_added_at
 * @property Carbon|null $last_viewed_at
 * @property Carbon|null $refreshed_at
 * @property Carbon $updated_at
 * @property-read LoyaltyProgram $program
 * @property-read Customer $customer
 */
class WalletPass extends Model
{
    use BelongsToSalon, HasPublicId;

    protected $fillable = ['program_id', 'customer_id', 'serial', 'token', 'desk_code', 'auth_token'];

    protected $attributes = ['version' => 1];

    protected $hidden = ['token', 'auth_token'];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'apple_added_at' => 'datetime',
            'google_added_at' => 'datetime',
            'last_viewed_at' => 'datetime',
            'refreshed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<LoyaltyProgram, $this> */
    public function program(): BelongsTo
    {
        return $this->belongsTo(LoyaltyProgram::class, 'program_id')->withTrashed();
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /** @return HasMany<WalletRegistration, $this> */
    public function registrations(): HasMany
    {
        return $this->hasMany(WalletRegistration::class);
    }

    /** The public card (any phone): root domain, unguessable 40-character token. */
    public function url(): string
    {
        return rtrim((string) config('app.url'), '/').'/w/'.$this->token;
    }

    public function formattedCode(): string
    {
        return substr($this->desk_code, 0, 4).'-'.substr($this->desk_code, 4, 4);
    }
}
