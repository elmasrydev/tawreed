<?php

namespace App\Actions\Subscription;

use App\Enums\ManualPaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Starts a plan the supplier paid for outside the site, such as in cash or by
 * bank transfer. Unlike a granted plan, the money counts as revenue.
 */
class RecordManualPayment
{
    public function __construct(private SubscribeToPlan $subscribeToPlan) {}

    /**
     * @param  float  $total  What the supplier handed over, VAT included.
     */
    public function handle(
        User $supplier,
        Plan $plan,
        float $total,
        ManualPaymentMethod $method,
        CarbonInterface $paidAt,
        ?string $transactionReference = null,
    ): Subscription {
        $net = round($total / (1 + SubscribeToPlan::VAT_RATE), 2);

        return DB::transaction(function () use ($supplier, $plan, $total, $net, $method, $paidAt, $transactionReference): Subscription {
            $payment = Payment::create([
                'supplier_id' => $supplier->id,
                'plan_id' => $plan->id,
                'gateway' => Payment::MANUAL_GATEWAY,
                'reference' => (string) Str::uuid(),
                'provider_transaction_id' => $transactionReference,
                'amount_egp' => $net,
                'vat_egp' => round($total - $net, 2),
                'total_egp' => $total,
                'status' => PaymentStatus::Paid,
                'method' => $method->value,
                'paid_at' => $paidAt,
            ]);

            $subscription = $this->subscribeToPlan->handle($payment, $transactionReference ?? $method->value);
            $payment->update(['subscription_id' => $subscription->id]);

            return $subscription;
        });
    }
}
