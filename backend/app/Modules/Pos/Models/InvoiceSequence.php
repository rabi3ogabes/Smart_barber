<?php

namespace App\Modules\Pos\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $kind
 * @property int $year
 * @property int $last_number
 */
class InvoiceSequence extends Model
{
    use BelongsToSalon;

    protected $fillable = ['kind', 'year', 'last_number'];
}
