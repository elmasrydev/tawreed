<?php

use App\Actions\Subscription\GrantPlan;
use App\Actions\Subscription\SubscribeToPlan;
use App\Enums\AdminPermission;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Subscriptions\Pages\ListSubscriptions;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function (): void {
    seedReferenceData();

    $this->supplier = User::factory()->supplier()->create();
    $this->monthly = Plan::query()->where('slug', 'monthly')->sole();
    $this->yearly = Plan::query()->where('slug', 'yearly')->sole();
    $this->input = [
        'supplier_id' => $this->supplier->id,
        'plan_id' => $this->monthly->id,
        'total' => 285,
        'method' => 'bank_transfer',
        'paid_at' => now()->subDay()->toDateString(),
        'transaction_reference' => 'TRX-1',
    ];

    $this->actingAs(User::factory()->limitedAdmin(AdminPermission::Billing)->create());
});

it('records money received outside the site and starts the plan', function (): void {
    Livewire::test(ListSubscriptions::class)
        ->callAction(TestAction::make('recordPayment')->table(), $this->input)
        ->assertHasNoFormErrors();

    $payment = Payment::query()->sole();
    $invoice = $this->supplier->invoices()->sole();

    expect($payment)->status->toBe(PaymentStatus::Paid)
        ->and([(float) $payment->amount_egp, (float) $payment->vat_egp, (float) $payment->total_egp])->toBe([250.0, 35.0, 285.0])
        ->and($payment->paid_at->toDateString())->toBe(now()->subDay()->toDateString())
        ->and((float) $invoice->total_egp)->toBe(285.0)
        ->and($this->supplier->hasActiveSubscription())->toBeTrue()
        ->and(view('supplier.invoice-pdf', ['invoice' => $invoice])->render())->toContain(__('enums.manual_payment_method.bank_transfer'));

    Livewire::test(ListPayments::class)->assertSee(__('enums.manual_payment_method.bank_transfer'));
});

it('fills in the plan price with VAT', function (): void {
    Livewire::test(ListSubscriptions::class)
        ->mountAction(TestAction::make('recordPayment')->table())
        ->set('mountedActions.0.data.plan_id', $this->monthly->id)
        ->assertSet('mountedActions.0.data.total', 285.0);
});

it('refuses the same transfer twice, a future date and no amount', function (array $change, string $field): void {
    Payment::factory()->forPlan($this->monthly)->create(['provider_transaction_id' => 'TRX-USED']);

    Livewire::test(ListSubscriptions::class)
        ->callAction(TestAction::make('recordPayment')->table(), [...$this->input, ...$change])
        ->assertHasFormErrors([$field]);

    expect($this->supplier->subscriptions()->exists())->toBeFalse();
})->with([
    'used reference' => [['transaction_reference' => 'TRX-USED'], 'transaction_reference'],
    'future date' => [['paid_at' => '2999-01-01'], 'paid_at'],
    'no amount' => [['total' => null], 'total'],
]);

it('keeps the trial days for the first paid plan after free or granted ones', function (): void {
    $granted = app(GrantPlan::class)->byAdmin($this->supplier, $this->yearly);
    expect($granted->starts_at->diffInDays($granted->ends_at))->toEqual($this->yearly->days);

    $this->actingAs($this->supplier)->get(route('supplier.subscription.checkout', $this->yearly))
        ->assertSee(__('subscription.trial_included', ['days' => $this->yearly->trial_days]));

    $pay = fn () => app(SubscribeToPlan::class)->handle(Payment::factory()->forPlan($this->yearly)->create(['supplier_id' => $this->supplier->id]), 'TXN');
    $paid = $pay();
    $second = $pay();

    expect($paid->starts_at->diffInDays($paid->ends_at))->toEqual($this->yearly->days + $this->yearly->trial_days)
        ->and($second->starts_at->diffInDays($second->ends_at))->toEqual($this->yearly->days);
});
