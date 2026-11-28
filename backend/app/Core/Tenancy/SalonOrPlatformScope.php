<?php

namespace App\Core\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Current salon's rows plus platform defaults (salon_id null); fails closed without a tenant.
 *
 * @template TModel of Model
 *
 * @implements Scope<TModel>
 */
final class SalonOrPlatformScope implements Scope
{
    /**
     * @param  Builder<covariant TModel>  $builder
     * @param  TModel  $model
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (Tenancy::isBypassed()) {
            return;
        }
        $salonId = Tenancy::id() ?? throw TenantNotResolved::forModel($model::class);
        $column = $model->qualifyColumn('salon_id');
        $builder->where(fn (Builder $q) => $q->where($column, $salonId)->orWhereNull($column));
    }
}
