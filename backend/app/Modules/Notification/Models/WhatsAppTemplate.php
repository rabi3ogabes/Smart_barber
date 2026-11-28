<?php

namespace App\Modules\Notification\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A message template as Meta last reported it (synced). Only `approved` ones can be sent.
 *
 * @property int $id
 * @property int $whatsapp_account_id
 * @property string $name
 * @property string $language
 * @property string $category
 * @property string $status
 * @property array<int, mixed> $components
 * @property int $body_params
 * @property Carbon $synced_at
 */
class WhatsAppTemplate extends Model
{
    use BelongsToSalon;

    protected $table = 'whatsapp_templates';

    protected $fillable = ['whatsapp_account_id', 'name', 'language', 'category', 'status', 'components', 'body_params', 'synced_at'];

    protected function casts(): array
    {
        return ['components' => 'array', 'body_params' => 'integer', 'synced_at' => 'datetime'];
    }
}
