<?php

namespace App\Modules\Pos\Http\Controllers;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Branch;
use App\Modules\Booking\Models\Booking;
use App\Modules\Customer\Models\Customer;
use App\Modules\Payment\Models\PaymentMethod;
use App\Modules\Pos\Actions\AddOrderItem;
use App\Modules\Pos\Actions\ApplyDiscount;
use App\Modules\Pos\Actions\CompletePosOrder;
use App\Modules\Pos\Actions\CreatePaymentLink;
use App\Modules\Pos\Actions\EditDraft;
use App\Modules\Pos\Actions\OpenOrder;
use App\Modules\Pos\Actions\RefundOrderItems;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderDiscount;
use App\Modules\Pos\Models\PosOrderItem;
use App\Modules\Pos\Support\OrderPresenter;
use App\Modules\Pos\Support\PosAccess;
use App\Modules\Staff\Models\Barber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * POS order endpoints, shared by the dashboard (session, JSON) and the staff app (/api/v1/staff/pos).
 * Amounts in requests are integer minor units; prices are never taken from the client except a tip.
 *
 * @group Staff POS
 */
final class PosOrderController
{
    public function store(Request $request, OpenOrder $open): JsonResponse
    {
        $data = $request->validate([
            'booking' => ['nullable', 'string', 'size:26'],
            'customer' => ['nullable', 'string', 'size:26'],
            'branch' => ['nullable', 'string', 'size:26'],
        ]);
        $user = $this->user($request);
        $booking = isset($data['booking']) ? Booking::query()->where('public_id', $data['booking'])->firstOrFail() : null;
        $branch = $booking !== null
            ? Branch::query()->findOrFail($booking->branch_id)
            : (isset($data['branch']) ? Branch::query()->where('public_id', $data['branch'])->firstOrFail() : Branch::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->firstOrFail());
        PosAccess::authorize($user, 'pos.access', $branch->id);
        $customer = isset($data['customer']) ? Customer::query()->where('public_id', $data['customer'])->firstOrFail() : null;

        $order = $open($branch, $user, $customer, $booking);

        return ApiResponse::success(OrderPresenter::present($order, $user), status: 201);
    }

    public function show(Request $request, PosOrder $order): JsonResponse
    {
        $user = $this->user($request);

        return ApiResponse::success(OrderPresenter::present(PosAccess::visible($user, $order), $user));
    }

    public function addItem(Request $request, PosOrder $order, AddOrderItem $add): JsonResponse
    {
        $user = $this->editor($request, $order);
        $data = $request->validate([
            'type' => ['required', Rule::enum(ItemType::class)->except([ItemType::Membership])],
            'ref' => ['nullable', 'string', 'size:26'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
            'barber' => ['nullable', 'string', 'size:26'],
            'amount' => ['nullable', 'integer', 'min:1'],
        ]);
        $add($order, ItemType::from($data['type']), $data['ref'] ?? null, (int) ($data['quantity'] ?? 1), $this->barber($data['barber'] ?? null), isset($data['amount']) ? (int) $data['amount'] : null);

        return ApiResponse::success(OrderPresenter::present($order->refresh(), $user));
    }

    public function updateItem(Request $request, PosOrder $order, int $item, EditDraft $edit): JsonResponse
    {
        $user = $this->editor($request, $order);
        $data = $request->validate(['quantity' => ['nullable', 'integer', 'min:1', 'max:99'], 'barber' => ['nullable', 'string', 'size:26']]);
        $edit->updateItem($order, $this->item($order, $item), isset($data['quantity']) ? (int) $data['quantity'] : null, $this->barber($data['barber'] ?? null), $request->exists('barber'));

        return ApiResponse::success(OrderPresenter::present($order->refresh(), $user));
    }

    public function removeItem(Request $request, PosOrder $order, int $item, EditDraft $edit): JsonResponse
    {
        $user = $this->editor($request, $order);
        $edit->removeItem($order, $this->item($order, $item));

        return ApiResponse::success(OrderPresenter::present($order->refresh(), $user));
    }

    public function setCustomer(Request $request, PosOrder $order, EditDraft $edit): JsonResponse
    {
        $user = $this->editor($request, $order);
        $id = $request->validate(['customer' => ['nullable', 'string', 'size:26']])['customer'] ?? null;
        $edit->setCustomer($order, $id === null ? null : Customer::query()->where('public_id', $id)->firstOrFail());

        return ApiResponse::success(OrderPresenter::present($order->refresh(), $user));
    }

    public function discount(Request $request, PosOrder $order, ApplyDiscount $apply): JsonResponse
    {
        $user = $this->user($request);
        PosAccess::visible($user, $order);
        PosAccess::authorize($user, 'pos.discount.apply', $order->branch_id);
        $data = $request->validate([
            'calc' => ['required', Rule::in(['fixed', 'percent'])],
            'value' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:190'],
            'item' => ['nullable', 'integer'],
        ]);
        $apply($order, $user, $data['calc'], (int) $data['value'], $data['reason'], isset($data['item']) ? $this->item($order, (int) $data['item']) : null);

        return ApiResponse::success(OrderPresenter::present($order->refresh(), $user));
    }

    public function removeDiscount(Request $request, PosOrder $order, int $discount, EditDraft $edit): JsonResponse
    {
        $user = $this->user($request);
        PosAccess::visible($user, $order);
        PosAccess::authorize($user, 'pos.discount.apply', $order->branch_id);
        $edit->removeDiscount($order, PosOrderDiscount::query()->where('pos_order_id', $order->id)->findOrFail($discount));

        return ApiResponse::success(OrderPresenter::present($order->refresh(), $user));
    }

    public function complete(Request $request, PosOrder $order, CompletePosOrder $complete): JsonResponse
    {
        $user = $this->user($request);
        PosAccess::visible($user, $order);
        PosAccess::authorize($user, 'payment.take', $order->branch_id);
        $data = $request->validate([
            'payments' => ['present', 'array', 'max:6'],
            'payments.*.method' => ['required', 'string', 'max:40'],
            'payments.*.amount' => ['required', 'integer', 'min:1'],
            'payments.*.tendered' => ['nullable', 'integer', 'min:1'],
        ]);
        /** @var list<array{method: string, amount: int, tendered?: int|null}> $payments */
        $payments = array_values($data['payments']);
        $done = $complete($order, $user, $payments);

        return ApiResponse::success(OrderPresenter::present($done, $user));
    }

    public function paymentLink(Request $request, PosOrder $order, CreatePaymentLink $link): JsonResponse
    {
        $user = $this->user($request);
        PosAccess::visible($user, $order);
        PosAccess::authorize($user, 'payment.take', $order->branch_id);

        return ApiResponse::success($link($order, $user, url('/pos?order='.$order->public_id)), status: 201);
    }

    public function refund(Request $request, PosOrder $order, RefundOrderItems $refund): JsonResponse
    {
        $user = $this->user($request);
        PosAccess::visible($user, $order);
        PosAccess::authorize($user, 'payment.refund', $order->branch_id);
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.item' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'method' => ['required', 'string', 'max:40', Rule::exists('payment_methods', 'code')->where('salon_id', $order->salon_id)],
            'reason' => ['required', 'string', 'max:190'],
        ]);
        $lines = array_map(fn (array $l) => ['item' => $this->item($order, (int) $l['item']), 'quantity' => (int) $l['quantity']], array_values($data['items']));
        $done = $refund($order, $user, $lines, $data['method'], $data['reason']);

        return ApiResponse::success(OrderPresenter::present($done, $user));
    }

    public function void(Request $request, PosOrder $order, EditDraft $edit): JsonResponse
    {
        $user = $this->user($request);
        PosAccess::visible($user, $order);
        PosAccess::authorize($user, 'pos.order.void', $order->branch_id);
        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:190']])['reason'] ?? null;

        return ApiResponse::success(OrderPresenter::present($edit->void($order, $user, $reason), $user));
    }

    /**
     * Active payment methods for the payment modal.
     *
     * @return list<array<string, mixed>>
     */
    public static function methods(): array
    {
        return PaymentMethod::query()->where('is_active', true)->orderBy('sort_order')->get()
            ->map(fn (PaymentMethod $m) => ['code' => $m->code, 'name' => $m->getTranslations('name'), 'type' => $m->type->value])->values()->all();
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        return $user instanceof User ? $user : throw new AppException(ErrorCode::Unauthenticated);
    }

    private function editor(Request $request, PosOrder $order): User
    {
        $user = $this->user($request);
        PosAccess::visible($user, $order);
        PosAccess::authorize($user, 'pos.access', $order->branch_id);

        return $user;
    }

    private function item(PosOrder $order, int $id): PosOrderItem
    {
        return PosOrderItem::query()->where('pos_order_id', $order->id)->find($id) ?? throw new AppException(ErrorCode::NotFound);
    }

    private function barber(?string $id): ?Barber
    {
        return $id === null ? null : (Barber::query()->where('public_id', $id)->first() ?? throw new AppException(ErrorCode::BarberNotEligible));
    }
}
