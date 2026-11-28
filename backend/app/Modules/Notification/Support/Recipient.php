<?php

namespace App\Modules\Notification\Support;

use App\Core\Identity\Models\CustomerAccount;
use App\Core\Identity\Models\Device;
use App\Core\Identity\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\Staff\Models\Barber;
use Illuminate\Database\Eloquent\Model;

/**
 * Who a notification goes to, and how they can be reached: a salon customer (with or without the
 * app) or a staff member. The in-app entry and the log always point at the salon-level record
 * (the customer profile or the user).
 */
final readonly class Recipient
{
    /**
     * @param  list<string>  $pushTokens
     */
    public function __construct(
        public string $audience,
        public Model $record,
        public string $locale,
        public ?string $name,
        public ?string $phone,
        public ?string $email,
        public array $pushTokens,
        public ?Customer $customer = null,
        public ?CustomerAccount $account = null,
        public ?User $user = null,
    ) {}

    public static function resolve(Model $notifiable): ?self
    {
        if ($notifiable instanceof Barber) {
            $notifiable = User::query()->find($notifiable->user_id) ?? $notifiable;
        }
        if ($notifiable instanceof Customer) {
            $account = $notifiable->customer_account_id === null ? null : CustomerAccount::query()->find($notifiable->customer_account_id);

            return new self(
                audience: NotificationCatalog::CUSTOMER,
                record: $notifiable,
                locale: in_array($notifiable->locale, ['ar', 'en'], true) ? $notifiable->locale : ($account->locale ?? 'ar'),
                name: $notifiable->name,
                phone: $notifiable->phone,
                email: $notifiable->email,
                pushTokens: $account === null ? [] : self::tokens($account, 'customer'),
                customer: $notifiable,
                account: $account,
            );
        }
        if ($notifiable instanceof User) {
            return new self(
                audience: NotificationCatalog::STAFF,
                record: $notifiable,
                locale: in_array($notifiable->locale, ['ar', 'en'], true) ? (string) $notifiable->locale : 'ar',
                name: $notifiable->name,
                phone: $notifiable->phone,
                email: $notifiable->email,
                pushTokens: self::tokens($notifiable, 'staff'),
                user: $notifiable,
            );
        }

        return null;
    }

    /** @return list<string> */
    private static function tokens(Model $owner, string $app): array
    {
        return Device::query()->where('owner_type', $owner->getMorphClass())->where('owner_id', $owner->getKey())->where('app', $app)
            ->pluck('fcm_token')->map(fn ($t) => (string) $t)->values()->all();
    }
}
