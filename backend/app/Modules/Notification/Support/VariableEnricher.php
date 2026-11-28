<?php

namespace App\Modules\Notification\Support;

use App\Core\Money\Money;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Models\BookingItem;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Loyalty\Models\LoyaltyReward;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Pos\Models\Invoice;
use App\Modules\Pos\Support\InvoiceRenderer;
use App\Modules\Smart\Models\QueueEntry;
use App\Modules\Staff\Models\Barber;
use App\Modules\Staff\Models\TimeOffRequest;
use Carbon\CarbonImmutable;

/**
 * Turns the ids an event carries (booking, queue entry, reward, invoice, membership, time-off
 * request) into the words a message needs, in the recipient's language and the branch's time
 * zone. Values come from the database at send time, so a message never states a stale time.
 */
final class VariableEnricher
{
    /**
     * @param  array<string, mixed>  $vars
     * @return array<string, mixed>
     */
    public static function enrich(Salon $salon, array $vars, string $locale, ?string $name): array
    {
        $out = $vars + ['salon_name' => $salon->getTranslation('name', $locale), 'name' => $name ?? ''];
        $tz = $salon->timezone ?: 'Asia/Qatar';

        if (is_string($vars['booking'] ?? null) && ($b = Booking::query()->where('public_id', $vars['booking'])->first()) !== null) {
            $branch = Branch::query()->find($b->branch_id);
            $tz = $branch->timezone ?? $tz;
            $at = CarbonImmutable::instance($b->starts_at)->setTimezone($tz)->locale($locale);
            $out += [
                'date' => $at->translatedFormat('l j F'),
                'time' => $at->format('H:i'),
                'barber_name' => Barber::query()->find($b->barber_id)?->getTranslation('display_name', $locale) ?? '',
                'branch_name' => $branch?->getTranslation('name', $locale) ?? '',
                'services' => BookingItem::query()->where('booking_id', $b->id)->orderBy('sort_order')->get()
                    ->map(fn (BookingItem $i) => $i->getTranslation('name', $locale))->implode($locale === 'ar' ? '، ' : ', '),
            ];
        }
        if (is_string($vars['entry'] ?? null) && ($e = QueueEntry::query()->where('public_id', $vars['entry'])->first()) !== null) {
            $out += [
                'time' => $e->estimated_start_at === null ? '' : CarbonImmutable::instance($e->estimated_start_at)->setTimezone($tz)->format('H:i'),
                'barber_name' => $e->assigned_barber_id === null ? '' : (Barber::query()->find($e->assigned_barber_id)?->getTranslation('display_name', $locale) ?? ''),
            ];
        }
        if (is_string($vars['reward'] ?? null) && ($r = LoyaltyReward::query()->where('public_id', $vars['reward'])->first()) !== null) {
            $out += ['program_name' => LoyaltyProgram::query()->find($r->program_id)?->getTranslation('name', $locale) ?? ''];
        }
        if (is_string($vars['invoice'] ?? null) && ($i = Invoice::query()->where('public_id', $vars['invoice'])->first()) !== null) {
            $out += [
                'receipt_url' => InvoiceRenderer::publicUrl($i, 'receipt'),
                'invoice_number' => $i->number,
                'total' => Money::ofMinor($i->total_amount, $i->currency)->format($locale),
            ];
        }
        if (is_string($vars['membership'] ?? null) && ($m = CustomerMembership::query()->with('plan')->where('public_id', $vars['membership'])->first()) !== null) {
            $out += [
                'plan_name' => $m->plan?->getTranslation('name', $locale) ?? '',
                'ends_on' => CarbonImmutable::parse($m->ends_on->toDateString())->locale($locale)->translatedFormat('j F'),
            ];
        }
        if (is_string($vars['request'] ?? null) && ($t = TimeOffRequest::query()->where('public_id', $vars['request'])->first()) !== null) {
            $from = CarbonImmutable::instance($t->starts_at)->setTimezone($tz)->locale($locale);
            $to = CarbonImmutable::instance($t->ends_at)->setTimezone($tz)->locale($locale);
            $out += [
                'barber_name' => Barber::query()->find($t->barber_id)?->getTranslation('display_name', $locale) ?? '',
                'from' => $from->translatedFormat('j M'),
                'to' => $to->translatedFormat('j M'),
                'status_label' => (string) __('notifications.status.'.$t->status->value, [], $locale),
            ];
        }

        return $out;
    }
}
