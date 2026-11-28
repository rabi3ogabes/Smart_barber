<?php

namespace App\Modules\Inventory\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/**
 * @property int $id
 * @property string $public_id
 * @property int $sort_order
 */
class ProductCategory extends Model
{
    use BelongsToSalon, HasPublicId, HasTranslations;

    /** @var list<string> */
    public array $translatable = ['name'];

    protected $fillable = ['name', 'sort_order'];
}
