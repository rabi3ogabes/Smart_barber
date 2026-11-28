<?php

namespace App\Modules\Marketing\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A saved campaign that runs by itself (e.g. "inactive for 45 days"). It runs only while active
 * and approved by someone with campaign.approve; any edit clears the approval.
 *
 * @property int $id
 * @property string $public_id
 * @property string $type
 * @property string $name
 * @property array{inactive_days?: int, repeat_days?: int} $config
 * @property array{channel: string, content: array<string, array{title: string, body: string}>, whatsapp_template?: string|null, whatsapp_params?: list<string>|null, offer_code_id?: int|null} $blueprint
 * @property bool $is_active
 * @property int $created_by
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property Carbon|null $last_run_at
 */
class AutomationRule extends Model
{
    use BelongsToSalon, HasPublicId;

    public const REACTIVATION = 'reactivation';

    protected $fillable = ['type', 'name', 'config', 'blueprint', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return ['config' => 'array', 'blueprint' => 'array', 'is_active' => 'boolean', 'approved_at' => 'datetime', 'last_run_at' => 'datetime'];
    }
}
