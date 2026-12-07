<?php

namespace App\Modules\Billing\Http\Controllers\Admin;

use App\Core\Audit\AuditLog;
use App\Core\Audit\AuditLogger;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\PlatformAdmin;
use App\Core\Identity\Support\TwoFactorPolicy;
use App\Modules\Billing\Actions\Invoicing;
use App\Modules\Billing\Actions\PlatformPayments;
use App\Modules\Billing\Models\PlatformInvoice;
use App\Modules\Billing\Support\BillingPresenter as Present;
use App\Modules\Billing\Support\InvoiceDocument;
use App\Modules\Billing\Support\PlatformMetrics;
use App\Modules\Billing\Support\PlatformSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Super Admin → Overview, invoices, system settings, the global audit log and provider health
 * (ADR-019). Overview numbers are database queries only (PlatformMetrics).
 */
final class AdminSystemController
{
    public function overview(): Response
    {
        return Inertia::render('Platform/Overview', ['metrics' => PlatformMetrics::overview()]);
    }

    public function invoices(Request $request): Response
    {
        $status = (string) $request->query('status', '');
        $rows = PlatformInvoice::query()->with('salon')->when(in_array($status, ['open', 'paid', 'void'], true), fn ($q) => $q->where('status', $status))
            ->when($request->boolean('overdue'), fn ($q) => $q->where('status', 'open')->where('due_at', '<', now()))->latest('id')->paginate(50)->withQueryString();

        return Inertia::render('Platform/Invoices', [
            'filters' => ['status' => $status, 'overdue' => $request->boolean('overdue')],
            'invoices' => collect($rows->items())->map(fn (PlatformInvoice $i) => Present::invoice($i) + ['salon' => ['id' => $i->salon?->public_id, 'name' => $i->salon?->getTranslations('name')]])->values(),
            'pagination' => ['page' => $rows->currentPage(), 'last' => $rows->lastPage(), 'total' => $rows->total()],
        ]);
    }

    public function markPaid(Request $request, string $invoice): JsonResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'min:3', 'max:190']]);
        app(PlatformPayments::class)->recordManual($this->invoice($invoice), $data['note'], $this->admin($request));

        return ApiResponse::success(Present::invoice($this->invoice($invoice)));
    }

    public function void(Request $request, string $invoice): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:190']]);
        $i = app(Invoicing::class)->void($this->invoice($invoice), $data['reason']);
        AuditLogger::record('platform.invoice_voided', $i, new: ['reason' => $data['reason']], salonId: $i->salon_id, actor: $this->admin($request));

        return ApiResponse::success(Present::invoice($i));
    }

    public function pdf(string $invoice): HttpResponse
    {
        $i = $this->invoice($invoice);

        return response(app(InvoiceDocument::class)->pdf($i), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.$i->number.'.pdf"']);
    }

    public function settings(): Response
    {
        return Inertia::render('Platform/Settings', ['settings' => PlatformSettings::all(), 'security' => $this->security()]);
    }

    /** Super Admin → Settings → Security: whether two-factor sign-in is mandatory (ADR-023). */
    public function saveSecurity(Request $request): JsonResponse
    {
        $data = $request->validate([
            'require_two_factor_salon' => ['required', 'boolean'],
            'require_two_factor_platform' => ['required', 'boolean'],
        ]);
        $old = $this->security();
        PlatformSettings::set(TwoFactorPolicy::SALON, (bool) $data['require_two_factor_salon']);
        PlatformSettings::set(TwoFactorPolicy::PLATFORM, (bool) $data['require_two_factor_platform']);
        $new = $this->security();
        AuditLogger::record('platform.security_updated', null, $old, $new, null, $this->admin($request));

        return ApiResponse::success($new);
    }

    public function saveSettings(Request $request): JsonResponse
    {
        $data = $request->validate([
            'billing.invoice_due_days' => ['required', 'integer', 'min:0', 'max:60'],
            'billing.grace_days' => ['required', 'integer', 'min:0', 'max:60'],
            'billing.suspend_after_grace_days' => ['required', 'integer', 'min:0', 'max:60'],
            'billing.reminder_days' => ['required', 'array', 'max:6'], 'billing.reminder_days.*' => ['integer', 'min:0', 'max:60'],
            'billing.tax_rate_bp' => ['required', 'integer', 'min:0', 'max:5000'],
            'platform.support_email' => ['required', 'email'],
        ]);
        $old = PlatformSettings::all();
        $flat = [
            'billing.invoice_due_days' => (int) $data['billing']['invoice_due_days'], 'billing.grace_days' => (int) $data['billing']['grace_days'],
            'billing.suspend_after_grace_days' => (int) $data['billing']['suspend_after_grace_days'],
            'billing.reminder_days' => array_values(array_unique(array_map('intval', $data['billing']['reminder_days']))),
            'billing.tax_rate_bp' => (int) $data['billing']['tax_rate_bp'], 'platform.support_email' => (string) $data['platform']['support_email'],
        ];
        sort($flat['billing.reminder_days']);
        foreach ($flat as $k => $v) {
            PlatformSettings::set($k, $v);
        }
        AuditLogger::record('platform.settings_updated', null, $old, $flat, null, $this->admin($request));

        return ApiResponse::success(PlatformSettings::all());
    }

    /** The audit log across every salon and the platform itself. */
    public function audit(Request $request): Response
    {
        $event = trim((string) $request->query('event', ''));
        $salon = trim((string) $request->query('salon', ''));
        $salonId = $salon === '' ? null : DB::table('salons')->where('public_id', $salon)->orWhere('slug', $salon)->value('id');
        $rows = AuditLog::query()->when($event !== '', fn ($q) => $q->where('event', 'like', $event.'%'))
            ->when($salon !== '', fn ($q) => $q->where('salon_id', $salonId ?? 0))
            ->when($request->boolean('impersonated'), fn ($q) => $q->whereNotNull('impersonator_id'))
            ->latest('id')->cursorPaginate(50)->withQueryString();
        $names = DB::table('salons')->whereIn('id', collect($rows->items())->pluck('salon_id')->filter()->unique())->pluck('slug', 'id');

        return Inertia::render('Platform/AuditLog', [
            'filters' => ['event' => $event, 'salon' => $salon, 'impersonated' => $request->boolean('impersonated')],
            'entries' => collect($rows->items())->map(fn (AuditLog $a) => [
                'id' => $a->id, 'event' => $a->event, 'salon' => $a->salon_id === null ? null : ($names[$a->salon_id] ?? null), 'actor_type' => $a->actor_type,
                'actor_id' => $a->actor_id, 'impersonator_id' => $a->impersonator_id, 'old' => $a->old_values, 'new' => $a->new_values,
                'ip' => $a->ip, 'at' => $a->created_at->toIso8601ZuluString(),
            ])->values(),
            'next' => $rows->nextCursor()?->encode(),
        ]);
    }

    /** Which providers are configured and how they behaved in the last 24 hours. */
    public function health(): Response
    {
        $since = now()->subDay();
        $configured = fn (string $provider, bool $hasKey) => $provider === 'fake' ? 'fake' : ($hasKey ? 'configured' : 'missing_key');
        $channel = fn (string $c) => [
            'sent' => DB::table('notification_logs')->where('channel', $c)->whereIn('status', ['sent', 'delivered', 'read'])->where('created_at', '>=', $since)->count(),
            'failed' => DB::table('notification_logs')->where('channel', $c)->where('status', 'failed')->where('created_at', '>=', $since)->count(),
        ];
        $redis = 'up';
        try {
            Redis::connection()->ping();
        } catch (Throwable) {
            $redis = 'down';
        }

        return Inertia::render('Platform/Health', ['providers' => [
            ['key' => 'payments', 'provider' => (string) config('smartbarber.payments.gateway'), 'state' => $configured((string) config('smartbarber.payments.gateway'), (string) config('smartbarber.payments.tap.secret_key') !== ''),
                'stats' => ['webhooks' => DB::table('gateway_webhook_events')->where('created_at', '>=', $since)->count(),
                    'errors' => DB::table('gateway_webhook_events')->where('created_at', '>=', $since)->whereNotNull('error')->count()]],
            ['key' => 'whatsapp', 'provider' => (string) config('smartbarber.whatsapp.provider'), 'state' => $configured((string) config('smartbarber.whatsapp.provider'), (string) config('smartbarber.whatsapp.app_secret') !== ''), 'stats' => $channel('whatsapp')],
            ['key' => 'push', 'provider' => 'fcm', 'state' => (string) config('smartbarber.push.fcm.project_id') !== '' ? 'configured' : 'missing_key', 'stats' => $channel('push')],
            ['key' => 'email', 'provider' => (string) config('mail.default'), 'state' => in_array(config('mail.default'), ['log', 'array'], true) ? 'fake' : 'configured', 'stats' => $channel('email')],
            ['key' => 'ai_image', 'provider' => (string) config('smartbarber.ai.image_provider'), 'state' => $configured((string) config('smartbarber.ai.image_provider'), (string) config('smartbarber.ai.openai.key') !== ''),
                'stats' => ['failed' => DB::table('ai_generations')->where('status', 'failed')->where('created_at', '>=', $since)->count(), 'succeeded' => DB::table('ai_generations')->where('status', 'succeeded')->where('created_at', '>=', $since)->count()]],
            ['key' => 'ai_text', 'provider' => (string) config('smartbarber.ai.text_provider'), 'state' => $configured((string) config('smartbarber.ai.text_provider'), (string) config('smartbarber.ai.anthropic.key') !== ''),
                'stats' => ['questions' => (int) DB::table('usage_records')->where('meter', 'assistant_question')->where('occurred_at', '>=', $since)->sum('quantity')]],
            ['key' => 'queue', 'provider' => (string) config('queue.default'), 'state' => $redis === 'up' ? 'configured' : 'down', 'stats' => ['failed_jobs' => DB::table('failed_jobs')->where('failed_at', '>=', $since)->count()]],
        ]]);
    }

    /** @return array{require_two_factor_salon: bool, require_two_factor_platform: bool} */
    private function security(): array
    {
        return ['require_two_factor_salon' => TwoFactorPolicy::salonRequired(), 'require_two_factor_platform' => TwoFactorPolicy::platformRequired()];
    }

    private function admin(Request $request): PlatformAdmin
    {
        $a = $request->user('platform');

        return $a instanceof PlatformAdmin ? $a : throw new AppException(ErrorCode::Unauthenticated);
    }

    private function invoice(string $id): PlatformInvoice
    {
        return PlatformInvoice::query()->where('public_id', $id)->first() ?? throw new AppException(ErrorCode::NotFound);
    }
}
