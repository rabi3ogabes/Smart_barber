<?php

namespace App\Modules\AiStudio\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $customer_id
 * @property int $generation_id
 */
class SavedStyle extends Model
{
    use BelongsToSalon;

    protected $table = 'ai_saved_styles';

    protected $fillable = ['customer_id', 'generation_id'];

    /** @return BelongsTo<Generation, $this> */
    public function generation(): BelongsTo
    {
        return $this->belongsTo(Generation::class);
    }
}
