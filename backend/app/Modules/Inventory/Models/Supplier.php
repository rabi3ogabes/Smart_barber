<?php

namespace App\Modules\Inventory\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property string|null $contact_name
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $notes
 */
class Supplier extends Model
{
    use BelongsToSalon, HasPublicId, SoftDeletes;

    protected $fillable = ['name', 'contact_name', 'phone', 'email', 'notes'];
}
