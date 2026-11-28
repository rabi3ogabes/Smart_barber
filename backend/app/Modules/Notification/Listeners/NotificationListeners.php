<?php

namespace App\Modules\Notification\Listeners;

use App\Core\Contracts\NotificationChannel;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Booking\Enums\BookingSource;
use App\Modules\Booking\Events\BookingCancelled;
use App\Modules\Booking\Events\BookingConfirmed;
use App\Modules\Booking\Events\BookingCreated;
use App\Modules\Booking\Events\BookingRescheduled;
use App\Modules\Booking\Models\Booking;
use App\Modules\Customer\Models\Customer;
use App\Modules\Loyalty\Events\LoyaltyRewardReady;
use App\Modules\Pos\Events\PosOrderCompleted;
use App\Modules\Pos\Models\Invoice;
use App\Modules\Staff\Models\Barber;

/**
 * Turns earlier phases' events into notifications (ADR-016). Walk-ins already in the chair
 * (queue and walk-in bookings) get no "booking confirmed".
 */
final class NotificationListeners
{
    public function __construct(private readonly NotificationChannel $notify) {}

    public function confirmed(BookingConfirmed $e): void
    {
        $this->booking($e->booking, 'booking.confirmed');
    }

    public function rescheduled(BookingRescheduled $e): void
    {
        $this->booking($e->booking, 'booking.rescheduled');
    }

    public function cancelled(BookingCancelled $e): void
    {
        $this->booking($e->booking, 'booking.cancelled');
    }

    /** Barbers hear about bookings customers make in the app. */
    public function created(BookingCreated $e): void
    {
        $b = $e->booking;
        if ($b->source !== BookingSource::App) {
            return;
        }
        $this->inSalon($b->salon_id, function () use ($b) {
            $barber = Barber::query()->find($b->barber_id);
            $customer = Customer::query()->find($b->customer_id);
            if ($barber !== null) {
                $this->notify->notify($barber, 'staff.new_booking', ['booking' => $b->public_id, 'name' => $customer->name ?? '']);
            }
        });
    }

    public function rewardReady(LoyaltyRewardReady $e): void
    {
        $r = $e->reward;
        $this->inSalon($r->salon_id, function () use ($r) {
            $customer = Customer::query()->find($r->customer_id);
            if ($customer !== null) {
                $this->notify->notify($customer, 'loyalty.reward_ready', ['reward' => $r->public_id]);
            }
        });
    }

    public function receipt(PosOrderCompleted $e): void
    {
        $order = $e->order;
        if ($order->customer_id === null) {
            return;
        }
        $this->inSalon($order->salon_id, function () use ($order) {
            $invoice = Invoice::query()->where('pos_order_id', $order->id)->latest('id')->first();
            $customer = Customer::query()->find($order->customer_id);
            if ($invoice !== null && $customer !== null) {
                $this->notify->notify($customer, 'pos.receipt', ['invoice' => $invoice->public_id, 'dedupe' => 'receipt:'.$invoice->public_id]);
            }
        });
    }

    private function booking(Booking $b, string $event): void
    {
        if (in_array($b->source, [BookingSource::Queue, BookingSource::WalkIn], true) || ($event !== 'booking.cancelled' && $b->starts_at->isPast())) {
            return;
        }
        $this->inSalon($b->salon_id, function () use ($b, $event) {
            $customer = Customer::query()->find($b->customer_id);
            if ($customer !== null) {
                $this->notify->notify($customer, $event, ['booking' => $b->public_id, 'dedupe' => $event.':'.$b->public_id.':'.$b->starts_at->toIso8601ZuluString()]);
            }
        });
    }

    private function inSalon(int $salonId, callable $work): void
    {
        $salon = Salon::query()->find($salonId);
        if ($salon !== null) {
            Tenancy::runAs($salon, $work);
        }
    }
}
