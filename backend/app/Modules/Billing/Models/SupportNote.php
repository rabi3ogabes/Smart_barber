<?php

namespace App\Modules\Billing\Models;

use App\Core\Identity\Models\PlatformAdmin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $salon_id
 * @property int $platform_admin_id
 * @property string $body
 */
class SupportNote extends Model
{
    protected $fillable = ['salon_id', 'platform_admin_id', 'body'];

    /** @return BelongsTo<PlatformAdmin, $this> */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(PlatformAdmin::class, 'platform_admin_id');
    }
}
