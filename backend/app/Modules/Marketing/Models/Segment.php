<?php

namespace App\Modules\Marketing\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A saved audience: a typed rule tree (SegmentRules) evaluated against the salon's customers
 * whenever it is counted or a campaign is sent.
 *
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property array{match: string, rules: list<array{field: string, op: string, value: mixed}>} $rules
 * @property int $cached_count
 * @property Carbon|null $counted_at
 */
class Segment extends Model
{
    use BelongsToSalon, HasPublicId, SoftDeletes;

    protected $fillable = ['name', 'rules', 'cached_count', 'counted_at'];

    protected function casts(): array
    {
        return ['rules' => 'array', 'cached_count' => 'integer', 'counted_at' => 'datetime'];
    }
}
