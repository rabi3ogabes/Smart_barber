<?php

namespace App\Modules\AiStudio\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A "Which style suits me?" answer, kept as given (inputs and outputs) for audit.
 *
 * @property int $id
 * @property int $customer_id
 * @property array<string, mixed> $inputs
 * @property array<string, mixed> $outputs
 * @property string $provider
 * @property string|null $model
 * @property Carbon $created_at
 */
class Recommendation extends Model
{
    use BelongsToSalon;

    public const UPDATED_AT = null;

    protected $table = 'ai_recommendations';

    protected $fillable = ['customer_id', 'inputs', 'outputs', 'provider', 'model'];

    protected function casts(): array
    {
        return ['inputs' => 'array', 'outputs' => 'array', 'created_at' => 'datetime'];
    }
}
