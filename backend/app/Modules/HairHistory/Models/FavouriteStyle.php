<?php

namespace App\Modules\HairHistory\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $customer_id
 * @property int $haircut_style_id
 */
class FavouriteStyle extends Model
{
    use BelongsToSalon;

    protected $table = 'customer_favourite_styles';

    protected $fillable = ['customer_id', 'haircut_style_id'];
}
