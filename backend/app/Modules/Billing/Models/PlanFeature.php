<?php

namespace App\Modules\Billing\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $plan_id
 * @property string $feature_key
 * @property array<string, int>|null $limits
 */
class PlanFeature extends Model
{
    public $timestamps = false;

    protected $fillable = ['plan_id', 'feature_key', 'limits'];

    protected function casts(): array
    {
        return ['limits' => 'array'];
    }
}
