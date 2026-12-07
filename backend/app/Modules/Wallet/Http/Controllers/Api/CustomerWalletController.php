<?php

namespace App\Modules\Wallet\Http\Controllers\Api;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Customer\Models\Customer;
use App\Modules\Wallet\Actions\IssuePass;
use App\Modules\Wallet\Contracts\AppleWallet;
use App\Modules\Wallet\Contracts\GoogleWallet;
use App\Modules\Wallet\Models\WalletPass;
use App\Modules\Wallet\Support\PassView;
use App\Modules\Wallet\Support\WalletAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The customer app's wallet card for one salon. The salon comes from the query, the customer only
 * from the signed-in account. Links point at the public card endpoints; the app opens them in the
 * system browser so iOS Wallet / Google Wallet take over.
 *
 * @group Customer wallet card
 */
final class CustomerWalletController
{
    public function show(Request $request, AppleWallet $apple, GoogleWallet $google): JsonResponse
    {
        [$salon, $account] = $this->context($request);

        return Tenancy::runAs($salon, function () use ($account, $apple, $google) {
            $available = WalletAccess::enabled() && WalletAccess::activeCard() !== null;
            $customer = Customer::query()->where('customer_account_id', $account->id)->first();
            $card = WalletAccess::activeCard();
            $pass = $customer !== null && $card !== null ? WalletPass::query()->where('program_id', $card->program_id)->where('customer_id', $customer->id)->first() : null;

            return ApiResponse::success($this->payload($available, $pass, $apple, $google));
        });
    }

    /** Creates the card on first use (idempotent: one per program and customer). */
    public function store(Request $request, IssuePass $issue, AppleWallet $apple, GoogleWallet $google): JsonResponse
    {
        [$salon, $account] = $this->context($request);

        return Tenancy::runAs($salon, function () use ($account, $issue, $apple, $google) {
            $customer = Customer::query()->where('customer_account_id', $account->id)->first() ?? throw new AppException(ErrorCode::NotFound);
            $pass = $issue($customer);

            return ApiResponse::success($this->payload(true, $pass, $apple, $google));
        });
    }

    /** @return array<string, mixed> */
    private function payload(bool $available, ?WalletPass $pass, AppleWallet $apple, GoogleWallet $google): array
    {
        $card = $pass !== null ? PassView::for($pass, app()->getLocale())->toArray() : null;

        return [
            'available' => $available,
            'card' => $card,
            'links' => $pass === null ? null : [
                'web' => $pass->url(),
                'apple' => $apple->enabled() ? $pass->url().'/pass.pkpass' : null,
                'google' => $google->enabled() ? $pass->url().'/google' : null,
            ],
        ];
    }

    /** @return array{0: Salon, 1: CustomerAccount} */
    private function context(Request $request): array
    {
        $account = $request->user('customer');
        if (! $account instanceof CustomerAccount) {
            throw new AppException(ErrorCode::Unauthenticated);
        }
        $key = (string) $request->query('salon', (string) $request->input('salon'));
        $salon = Salon::query()->where(fn ($q) => $q->where('slug', $key)->orWhere('public_id', $key))->where('status', '!=', Salon::STATUS_CLOSED)->first()
            ?? throw new AppException(ErrorCode::NotFound);

        return [$salon, $account];
    }
}
