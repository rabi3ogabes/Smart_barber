<?php

namespace App\Modules\Wallet\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;

/**
 * An Apple device that installed a pass (PassKit web service). Written only by the web service,
 * inside the pass's salon.
 *
 * @property int $id
 * @property int $wallet_pass_id
 * @property string $device_library_id
 * @property string $push_token
 * @property string $pass_type_id
 */
class WalletRegistration extends Model
{
    use BelongsToSalon;

    protected $fillable = ['wallet_pass_id', 'device_library_id', 'push_token', 'pass_type_id'];
}
