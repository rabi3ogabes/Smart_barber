<?php

namespace App\Modules\Billing\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One sent usage warning (80%) or limit notice (100%) per salon, meter and period.
 *
 * @property int $id
 * @property int $salon_id
 * @property string $meter
 * @property string $period
 * @property int $level
 */
class UsageAlert extends Model
{
    public const UPDATED_AT = null;

    /** Written by Billing only, never from request input; created with forceCreate. */
    protected $guarded = ['*'];
}
