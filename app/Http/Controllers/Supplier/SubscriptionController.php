<?php

namespace App\Http\Controllers\Supplier;

use App\Actions\Subscription\GrantPlan;
use App\Actions\Subscription\SettlePayment;
use App\Actions\Subscription\StartSubscriptionCheckout;
use App\Actions\Subscription\SubscribeToPlan;
use App\Contracts\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidPaymentSignatureException;
use App\Exceptions\PaymentFailedException;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Plan;
use App\Support\ShellState;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class SubscriptionController extends Controller
{
    public function show(Request $request): View
    {
        $supplier = $request->user();

        $account = ShellState::supplierAccount($supplier);

        return view('supplier.subscription', [
            'plans' => Plan::query()->active()->get()
                ->reject(fn (Plan $plan): bool => $plan->isFree() && ! GrantPlan::canClaimFree($supplier, $plan)),
            'subscription' => $account['subscription'],
            'account' => $account,
            'lastSubscription' => $account['subscription'] ? null : $supplier->subscriptions()->with('plan')->latest('ends_at')->first(),
            'isFirstSubscription' => ! $supplier->subscriptions()->exists(),
            'invoices' => $supplier->invoices()->with('subscription.plan')->latest('issued_at')->take(12)->get(),
        ]);
    }

    /**
     * Order summary for a plan before the supplier is sent to Paymob to pay by card.
     */
    public function checkout(Request $request, Plan $plan): View
    {
        abort_unless($plan->is_active, 404);

        $vat = round((float) $plan->price_egp * SubscribeToPlan::VAT_RATE, 2);

        return view('supplier.checkout', [
            'plan' => $plan,
            'vat' => $vat,
            'total' => (float) $plan->price_egp + $vat,
            'account' => ShellState::supplierAccount($request->user()),
            'isFirstSubscription' => ! $request->user()->subscriptions()->exists(),
        ]);
    }

    /**
     * Opens a hosted checkout for the plan and sends the supplier there. A
     * free plan starts at once.
     */
    public function store(Request $request, Plan $plan, StartSubscriptionCheckout $startCheckout, GrantPlan $grantPlan): RedirectResponse
    {
        abort_unless($plan->is_active, 404);

        if ($plan->isFree()) {
            $grantPlan->claimFree($request->user(), $plan);

            return redirect()->route('supplier.subscription')->with('status', __('subscription.activated'));
        }

        try {
            $checkoutUrl = $startCheckout->handle($request->user(), $plan);
        } catch (PaymentFailedException) {
            return back()->with('status', __('subscription.payment_failed'));
        }

        return redirect()->away($checkoutUrl);
    }

    /**
     * Where the gateway sends the supplier back after paying. The webhook is
     * the source of truth, but a signed redirect is settled here too so the
     * supplier sees their plan straight away if it arrives first.
     */
    public function paymentReturn(Request $request, PaymentGateway $gateway, SettlePayment $settlePayment): RedirectResponse
    {
        try {
            $result = $gateway->verifyCallback($this->rawQuery($request));
        } catch (InvalidPaymentSignatureException) {
            return redirect()->route('supplier.subscription')->with('status', __('subscription.payment_failed'));
        }

        $payment = Payment::query()
            ->where('reference', $result->reference)
            ->where('supplier_id', $request->user()->id)
            ->firstOrFail();

        $payment = $settlePayment->handle($result) ?? $payment;

        return match ($payment->status) {
            PaymentStatus::Paid => redirect()->route('supplier.subscription')->with('status', __('subscription.activated')),
            PaymentStatus::Pending => redirect()->route('supplier.subscription')->with('status', __('subscription.payment_pending')),
            default => redirect()->route('supplier.subscription.checkout', $payment->plan_id)->with('status', __('subscription.payment_failed')),
        };
    }

    public function toggleAutoRenew(Request $request): RedirectResponse
    {
        $subscription = $request->user()->activeSubscription();

        abort_if($subscription === null, 404);

        $subscription->update(['auto_renew' => ! $subscription->auto_renew]);

        return back()->with('status', __('subscription.auto_renew_updated'));
    }

    /**
     * Renders the electronic invoice the prototype offers as a PDF download.
     */
    public function invoice(Request $request, Invoice $invoice): Response
    {
        abort_unless($invoice->supplier_id === $request->user()->id, 403);

        $invoice->load(['subscription.plan', 'supplier.supplierProfile']);

        return Pdf::loadView('supplier.invoice-pdf', ['invoice' => $invoice])
            ->download("{$invoice->number}.pdf");
    }

    /**
     * Reads the query string without PHP's rewriting of dots in keys to
     * underscores, since Paymob signs keys such as "source_data.pan".
     *
     * @return array<string, string>
     */
    private function rawQuery(Request $request): array
    {
        $fields = [];

        foreach (explode('&', (string) $request->server('QUERY_STRING')) as $pair) {
            if ($pair === '') {
                continue;
            }

            [$key, $value] = array_pad(explode('=', $pair, 2), 2, '');
            $fields[urldecode($key)] = urldecode($value);
        }

        return $fields;
    }
}
