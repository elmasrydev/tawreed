<?php

namespace App\Actions\Subscription;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Starts a plan with no money changing hands: a free plan a supplier claims,
 * or any plan an admin gives them.
 */
class GrantPlan
{
    public function __construct(private SubscribeToPlan $subscribeToPlan) {}

    /**
     * A supplier may claim each free plan once; otherwise it could be renewed
     * forever.
     *
     * @throws ValidationException
     */
    public function claimFree(User $supplier, Plan $plan): Subscription
    {
        abort_unless($plan->isFree() && $plan->is_active, 404);

        return DB::transaction(function () use ($supplier, $plan): Subscription {
            User::query()->whereKey($supplier->id)->lockForUpdate()->first();

            if (! self::canClaimFree($supplier, $plan)) {
                throw ValidationException::withMessages(['plan' => __('subscription.free_plan_used')]);
            }

            return $this->start($supplier, $plan, 'free');
        });
    }

    public function byAdmin(User $supplier, Plan $plan): Subscription
    {
        return DB::transaction(fn (): Subscription => $this->start($supplier, $plan, 'admin'));
    }

    public static function canClaimFree(User $supplier, Plan $plan): bool
    {
        return ! $supplier->subscriptions()->where('plan_id', $plan->id)->exists();
    }

    /**
     * Recorded as a settled zero-value payment, so the billing history is
     * complete.
     */
    private function start(User $supplier, Plan $plan, string $source): Subscription
    {
        $payment = Payment::create([
            'supplier_id' => $supplier->id,
            'plan_id' => $plan->id,
            'gateway' => $source,
            'reference' => (string) Str::uuid(),
            'amount_egp' => 0,
            'vat_egp' => 0,
            'total_egp' => 0,
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);

        $subscription = $this->subscribeToPlan->handle($payment, $source);
        $payment->update(['subscription_id' => $subscription->id]);

        return $subscription;
    }
}
