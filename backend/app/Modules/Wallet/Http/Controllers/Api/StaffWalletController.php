<?php

namespace App\Modules\Wallet\Http\Controllers\Api;

use App\Core\Authorization\Access;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Modules\Wallet\Actions\IssuePass;
use App\Modules\Wallet\Actions\StampVisit;
use App\Modules\Wallet\Models\WalletPass;
use App\Modules\Wallet\Support\PassView;
use App\Modules\Wallet\Support\WalletAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Staff app desk scan: read the customer's card QR (or type its code) and stamp the visit.
 * The salon is the staff token's; a card from another salon is simply not found.
 *
 * @group Staff wallet scan
 */
final class StaffWalletController
{
    public function scan(Request $request): JsonResponse
    {
        $this->authorize($request);
        $data = $request->validate(['code' => ['required', 'string', 'max:200']]);
        $pass = IssuePass::findByInput($data['code']) ?? throw new AppException(ErrorCode::NotFound);

        return ApiResponse::success(PassView::for($pass, app()->getLocale())->toArray());
    }

    public function stamp(Request $request, string $pass, StampVisit $stamp): JsonResponse
    {
        $user = $this->authorize($request);
        $model = WalletPass::query()->where('public_id', $pass)->first() ?? throw new AppException(ErrorCode::NotFound);
        $stamp($model, $user);

        return ApiResponse::success(PassView::for($model->refresh(), app()->getLocale())->toArray());
    }

    private function authorize(Request $request): User
    {
        $user = $request->user();
        if (! $user instanceof User || Access::scope($user, 'wallet.stamp') === null) {
            throw new AppException(ErrorCode::Forbidden);
        }
        if (! WalletAccess::enabled()) {
            throw new AppException(ErrorCode::FeatureNotAvailable);
        }

        return $user;
    }
}
