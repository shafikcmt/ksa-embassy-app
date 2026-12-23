<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Illuminate\Support\Facades\DB;

/**
 * Turns a verified payment into a subscription. Manual review calls approve();
 * a payment gateway, once there is a merchant account, can call the same method.
 */
class SubscriptionPaymentService
{
    public function approve(SubscriptionPayment $payment, ?int $reviewerId): void
    {
        DB::transaction(function () use ($payment, $reviewerId) {
            $payment = SubscriptionPayment::lockForUpdate()->findOrFail($payment->id);
            if ($payment->status !== 'pending') {
                return; // already handled: never give a second period
            }

            // Days still left are kept: the new period starts after the current one.
            $currentEnd = Subscription::where('agency_id', $payment->agency_id)
                ->whereIn('status', ['active', 'trial'])->max('end_date');
            $start = $currentEnd && today()->lt($currentEnd) ? \Carbon\Carbon::parse($currentEnd) : today();

            $subscription = Subscription::create([
                'agency_id'      => $payment->agency_id,
                'plan_id'        => $payment->plan_id,
                'start_date'     => $start,
                'end_date'       => $start->copy()->addDays($payment->plan->duration_days),
                'status'         => 'active',
                'payment_status' => 'paid',
                'amount'         => $payment->amount,
                'notes'          => SubscriptionPayment::METHODS[$payment->method].' TrxID '.$payment->trx_id,
            ]);

            $payment->forceFill(['status' => 'approved', 'subscription_id' => $subscription->id,
                'reviewed_by' => $reviewerId, 'reviewed_at' => now()])->save();
        });
    }

    public function reject(SubscriptionPayment $payment, ?int $reviewerId, ?string $note): void
    {
        SubscriptionPayment::whereKey($payment->id)->where('status', 'pending')->update([
            'status' => 'rejected', 'admin_note' => $note, 'reviewed_by' => $reviewerId, 'reviewed_at' => now(),
        ]);
    }
}
