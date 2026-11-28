<?php

namespace App\Modules\Pos\Http\Controllers\Api;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Customer\Models\Customer;
use App\Modules\Pos\Models\Invoice;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Support\InvoiceRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The customer's own invoices and credit notes, across salons (found only through the account's own
 * salon profiles). The document itself is a signed, expiring link.
 *
 * @group Customer invoices
 */
final class CustomerInvoiceController
{
    public function index(Request $request): JsonResponse
    {
        $account = $this->account($request);
        $invoices = Tenancy::bypass(fn () => Invoice::query()
            ->whereIn('pos_order_id', PosOrder::query()->whereIn('customer_id', Customer::query()->where('customer_account_id', $account->id)->select('id'))->select('id'))
            ->orderByDesc('issued_at')->cursorPaginate(20));
        $salons = Salon::query()->whereIn('id', collect($invoices->items())->pluck('salon_id'))->get()->keyBy('id');

        return ApiResponse::success(collect($invoices->items())->map(fn (Invoice $i) => $this->present($i, $salons->get($i->salon_id)))->all(), meta: ['next_cursor' => $invoices->nextCursor()?->encode()]);
    }

    public function show(Request $request, string $invoice): JsonResponse
    {
        $account = $this->account($request);
        $model = Tenancy::bypass(fn () => Invoice::query()->where('public_id', $invoice)
            ->whereIn('pos_order_id', PosOrder::query()->whereIn('customer_id', Customer::query()->where('customer_account_id', $account->id)->select('id'))->select('id'))
            ->first()) ?? throw new AppException(ErrorCode::NotFound);

        return ApiResponse::success($this->present($model, Salon::query()->find($model->salon_id)) + [
            'url' => InvoiceRenderer::publicUrl($model),
            'pdf_url' => InvoiceRenderer::publicUrl($model, 'pdf'),
            'expires_in_days' => InvoiceRenderer::LINK_DAYS,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Invoice $i, ?Salon $salon): array
    {
        return [
            'id' => $i->public_id,
            'number' => $i->number,
            'kind' => $i->kind,
            'issued_at' => $i->issued_at->toIso8601ZuluString(),
            'total' => $i->money($i->total_amount),
            'salon' => $salon === null ? null : ['id' => $salon->public_id, 'name' => $salon->getTranslations('name')],
        ];
    }

    private function account(Request $request): CustomerAccount
    {
        $a = $request->user('customer');

        return $a instanceof CustomerAccount ? $a : throw new AppException(ErrorCode::Unauthenticated);
    }
}
