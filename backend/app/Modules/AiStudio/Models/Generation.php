<?php

namespace App\Modules\AiStudio\Models;

use App\Core\Media\Media;
use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use App\Modules\HairHistory\Models\HaircutStyle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One try-on: the chosen params, the queued job's status and attempts, the provider's result
 * (private media), cost and latency.
 *
 * @property int $id
 * @property string $public_id
 * @property int $salon_id
 * @property int $session_id
 * @property int $customer_id
 * @property array<string, string|null> $params
 * @property int|null $hair_style_id
 * @property int|null $result_media_id
 * @property string|null $provider
 * @property string|null $model
 * @property int $cost_units
 * @property int|null $latency_ms
 * @property string $status
 * @property int $attempts
 * @property string|null $error_code
 * @property string|null $error_message
 * @property Carbon|null $finished_at
 * @property Carbon $created_at
 */
class Generation extends Model
{
    use BelongsToSalon, HasPublicId;

    public const QUEUED = 'queued';

    public const PROCESSING = 'processing';

    public const SUCCEEDED = 'succeeded';

    public const FAILED = 'failed';

    protected $table = 'ai_generations';

    protected $fillable = ['session_id', 'customer_id', 'params', 'hair_style_id', 'status'];

    protected $attributes = ['status' => self::QUEUED, 'attempts' => 0, 'cost_units' => 0];

    protected function casts(): array
    {
        return ['params' => 'array', 'attempts' => 'integer', 'cost_units' => 'integer', 'latency_ms' => 'integer', 'finished_at' => 'datetime'];
    }

    /** @return BelongsTo<StudioSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(StudioSession::class, 'session_id');
    }

    /** @return BelongsTo<Media, $this> */
    public function result(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'result_media_id');
    }

    /** @return BelongsTo<HaircutStyle, $this> */
    public function hairStyle(): BelongsTo
    {
        return $this->belongsTo(HaircutStyle::class, 'hair_style_id')->withTrashed();
    }
}
