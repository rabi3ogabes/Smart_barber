<?php

namespace App\Core\Tenancy;

use App\Core\Tenancy\Models\Salon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * A tenant model that also has platform defaults (`salon_id` null, erd "Tenancy"): reads see the
 * current salon's rows plus the platform's; writes create only current-salon rows, and a platform
 * row can't be changed or deleted from inside a salon (only with Tenancy::bypass()).
 *
 * @mixin Model
 */
trait BelongsToSalonOrPlatform
{
    public static function bootBelongsToSalonOrPlatform(): void
    {
        static::addGlobalScope(new SalonOrPlatformScope);

        static::creating(function (Model $model): void {
            if (Tenancy::isBypassed() && $model->getAttribute('salon_id') === null) {
                return; // a platform default, written by a platform process
            }
            $current = Tenancy::id() ?? throw TenantNotResolved::forModel($model::class);
            if ($model->getAttribute('salon_id') !== null && (int) $model->getAttribute('salon_id') !== $current && ! Tenancy::isBypassed()) {
                throw TenantNotResolved::crossTenantWrite($model::class);
            }
            $model->setAttribute('salon_id', $model->getAttribute('salon_id') ?? $current);
        });

        $guard = function (Model $model): void {
            if (Tenancy::isBypassed()) {
                return;
            }
            if ($model->getOriginal('salon_id') === null) {
                throw new LogicException('Platform defaults are read-only inside a salon.');
            }
            if ($model->isDirty('salon_id') || (int) $model->getOriginal('salon_id') !== Tenancy::id()) {
                throw TenantNotResolved::crossTenantWrite($model::class);
            }
        };
        static::updating($guard);
        static::deleting($guard);
    }

    public function isPlatformDefault(): bool
    {
        return $this->getAttribute('salon_id') === null;
    }

    /**
     * @return BelongsTo<Salon, $this>
     */
    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }
}
