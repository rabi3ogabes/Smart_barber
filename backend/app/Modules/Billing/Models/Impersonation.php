<?php

namespace App\Modules\Billing\Models;

use App\Core\Identity\Models\PlatformAdmin;
use App\Core\Identity\Models\User;
use App\Core\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A support session in which a platform admin acts as a salon's owner, with a reason. Logged,
 * audited and shown to the salon (ADR-019).
 *
 * @property int $id
 * @property string $public_id
 * @property int $platform_admin_id
 * @property int $salon_id
 * @property int $user_id
 * @property string $reason
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property Carbon|null $started_at
 * @property Carbon|null $ended_at
 * @property string|null $ip
 * @property Carbon $created_at
 */
class Impersonation extends Model
{
    use HasPublicId;

    protected $fillable = ['platform_admin_id', 'salon_id', 'user_id', 'reason', 'token_hash', 'expires_at', 'ip'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'started_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    /** @return BelongsTo<PlatformAdmin, $this> */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(PlatformAdmin::class, 'platform_admin_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
