<?php

namespace App\Modules\Pos\Http\Controllers\Web;

use App\Core\Authorization\Access;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Tenancy;
use App\Modules\Pos\Actions\SendInvoice;
use App\Modules\Pos\Models\Invoice;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Support\InvoiceRenderer;
use App\Modules\Pos\Support\OrderPresenter;
use App\Modules\Pos\Support\PosAccess;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Invoices and credit notes: list, the sale behind one, A4 PDF, 80 mm receipt, and send by link.
 */
final class InvoiceController
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $f = $request->validate(['q' => ['nullable', 'string', 'max:40'], 'kind' => ['nullable', Rule::in([Invoice::INVOICE, Invoice::CREDIT_NOTE])], 'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d']]);
        $branchIds = Access::branchIds($user, Tenancy::membership(), 'invoice.view');
        $tz = Tenancy::current()->timezone ?? 'Asia/Qatar';
        $from = CarbonImmutable::parse($f['from'] ?? now($tz)->subDays(30)->toDateString(), $tz)->startOfDay();
        $to = CarbonImmutable::parse($f['to'] ?? now($tz)->toDateString(), $tz)->endOfDay();

        $page = Invoice::query()
            ->when($branchIds !== null, fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->when($f['kind'] ?? null, fn ($q, $k) => $q->where('kind', $k))
            ->when($f['q'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w->where('number', 'like', '%'.addcslashes($s, '%_').'%')->orWhere('customer_snapshot->name', 'like', '%'.addcslashes($s, '%_').'%')))
            ->whereBetween('issued_at', [$from->utc(), $to->utc()])
            ->with('order')->orderByDesc('issued_at')->orderByDesc('id')->paginate(25)->withQueryString();

        return Inertia::render('Invoices/Index', [
            'invoices' => collect($page->items())->map(fn (Invoice $i) => [
                'id' => $i->public_id, 'number' => $i->number, 'kind' => $i->kind, 'issued_at' => $i->issued_at->toIso8601ZuluString(),
                'customer' => $i->customer_snapshot['name'] ?? null, 'total' => $i->money($i->total_amount), 'order' => $i->order?->public_id,
                'order_status' => $i->order?->status->value,
            ])->all(),
            'pagination' => ['current' => $page->currentPage(), 'last' => $page->lastPage(), 'total' => $page->total(), 'prev' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()],
            'filters' => ['q' => $f['q'] ?? null, 'kind' => $f['kind'] ?? null, 'from' => $from->toDateString(), 'to' => $to->toDateString()],
            'timezone' => $tz,
        ]);
    }

    /** The sale behind an invoice (for the drawer: lines, payments, refund). */
    public function order(Request $request, PosOrder $order): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::success(OrderPresenter::present(PosAccess::visible($user, $order), $user));
    }

    public function pdf(Request $request, Invoice $invoice, InvoiceRenderer $renderer): HttpResponse
    {
        $this->visible($request, $invoice);

        return response($renderer->pdf($invoice), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.$invoice->number.'.pdf"']);
    }

    public function receipt(Request $request, Invoice $invoice, InvoiceRenderer $renderer): HttpResponse
    {
        $this->visible($request, $invoice);

        return response($renderer->html($invoice, 'receipt'));
    }

    public function send(Request $request, Invoice $invoice, SendInvoice $send): JsonResponse
    {
        $user = $this->visible($request, $invoice);
        PosAccess::authorize($user, 'invoice.resend', $invoice->branch_id);
        $data = $request->validate(['channel' => ['required', Rule::in(['email', 'whatsapp'])], 'to' => ['nullable', 'string', 'max:190']]);

        return ApiResponse::success($send($invoice, $user, $data['channel'], $data['to'] ?? null), __('ui.invoices.sent'));
    }

    private function visible(Request $request, Invoice $invoice): User
    {
        $user = $request->user();
        if (! $user instanceof User || ! PosAccess::allows($user, 'invoice.view', $invoice->branch_id)) {
            throw new AppException(ErrorCode::NotFound);
        }

        return $user;
    }
}
