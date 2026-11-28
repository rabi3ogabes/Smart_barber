<?php

namespace App\Modules\Membership\Jobs;

use App\Core\Exceptions\AppException;
use App\Core\Money\Money;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Membership\Models\MembershipCharge;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Payment\Actions\ChargeSavedMethod;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Charges a pending renewal to the member's saved payment method (rule 9: outside the request).
 * The payment's success (now, or by webhook) renews the membership (MembershipListeners).
 * A charge that already has a payment is never charged again.
 */
final class ChargeRenewal implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public readonly int $chargeId, public readonly int $salonId)
    {
        $this->onQueue('payments');
    }

    public function handle(ChargeSavedMethod $charge): void
    {
        $salon = Salon::query()->find($this->salonId);
        if ($salon === null) {
            return;
        }
        Tenancy::runAs($salon, function () use ($charge, $salon) {
            $row = MembershipCharge::query()->find($this->chargeId);
            if ($row === null || $row->status !== 'pending' || $row->payment_id !== null || $row->customer_membership_id === null) {
                return;
            }
            $cm = CustomerMembership::query()->find($row->customer_membership_id);
            if ($cm === null || $cm->gateway_subscription_ref === null) {
                return;
            }
            $plan = MembershipPlan::withTrashed()->findOrFail($cm->plan_id);
            try {
                $payment = $charge($row, Money::ofMinor($cm->price_snapshot, $cm->currency), $cm->home_branch_id, $cm->customer_id, $cm->gateway_subscription_ref, (string) $plan->getTranslation('name', $salon->default_locale ?? 'en'));
            } catch (AppException) {
                return; // no recurring gateway configured: reception renews at the POS
            }
            $row->forceFill(['payment_id' => $payment->id])->save();
        });
    }
}
