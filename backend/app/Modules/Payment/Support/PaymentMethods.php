<?php

namespace App\Modules\Payment\Support;

use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Payment\Enums\PaymentMethodType;
use App\Modules\Payment\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Collection;

/**
 * A salon's payment methods. Created on first use with sensible defaults (cash and card terminal on;
 * online on only when a gateway is configured). Salons switch them on and off in Settings.
 */
final class PaymentMethods
{
    /**
     * @return Collection<int, PaymentMethod>
     */
    public static function for(Salon $salon, bool $activeOnly = false): Collection
    {
        return Tenancy::runAs($salon, function () use ($salon, $activeOnly) {
            if (! PaymentMethod::query()->exists()) {
                self::seedDefaults($salon);
            }

            return PaymentMethod::query()->when($activeOnly, fn ($q) => $q->where('is_active', true))->orderBy('sort_order')->orderBy('id')->get();
        });
    }

    private static function seedDefaults(Salon $salon): void
    {
        $defaults = [
            ['cash', ['ar' => 'نقدًا', 'en' => 'Cash'], PaymentMethodType::Cash, true],
            ['card', ['ar' => 'بطاقة (جهاز الدفع)', 'en' => 'Card (terminal)'], PaymentMethodType::CardTerminal, true],
            ['online', ['ar' => 'رابط دفع', 'en' => 'Payment link'], PaymentMethodType::Online, Gateways::default() !== null],
            ['wallet', ['ar' => 'محفظة إلكترونية', 'en' => 'Wallet'], PaymentMethodType::Wallet, false],
            ['other', ['ar' => 'أخرى', 'en' => 'Other'], PaymentMethodType::Other, false],
        ];
        foreach ($defaults as $i => [$code, $name, $type, $active]) {
            PaymentMethod::query()->firstOrCreate(['code' => $code], ['name' => $name, 'type' => $type, 'is_active' => $active, 'sort_order' => $i]);
        }
    }
}
