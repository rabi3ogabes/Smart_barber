<?php

namespace App\Modules\HairHistory\Actions;

use App\Modules\Customer\Models\Customer;
use App\Modules\HairHistory\Models\FavouriteStyle;
use App\Modules\HairHistory\Models\HaircutStyle;

final class ToggleFavouriteStyle
{
    public function __invoke(Customer $customer, HaircutStyle $style, bool $favourite): void
    {
        if ($favourite) {
            FavouriteStyle::query()->firstOrCreate(['customer_id' => $customer->id, 'haircut_style_id' => $style->id]);
        } else {
            FavouriteStyle::query()->where('customer_id', $customer->id)->where('haircut_style_id', $style->id)->delete();
        }
    }
}
