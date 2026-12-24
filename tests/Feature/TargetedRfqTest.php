<?php

use App\Enums\RfqStatus;
use App\Enums\SampleStatus;
use App\Models\Governorate;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Rfq;
use App\Models\User;
use App\Notifications\PlatformNotification;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function (): void {
    seedReferenceData();
    Notification::fake();

    $this->buyer = User::factory()->buyer()->create();
    $this->target = User::factory()->supplier()->create();
    $this->bystander = User::factory()->supplier()->create();
    $this->product = Product::factory()->create([
        'supplier_profile_id' => $this->target->supplierProfile->id,
        'name' => 'Corrugated box',
        'description' => 'Five-layer corrugated box, 40 x 30 x 30 cm.',
    ]);
});

function wizardFor(User $buyer, Product $product)
{
    return Livewire::withQueryParams(['product' => $product->id])->actingAs($buyer)->test('buyer.create-rfq');
}

function reachReview($wizard)
{
    return $wizard->call('next')->assertHasNoErrors()
        ->set('governorate_id', Governorate::query()->value('id'))
        ->set('delivery_date', now()->addDays(20)->toDateString())
        ->call('next')->assertHasNoErrors()
        ->set('quote_deadline', now()->addDays(10)->toDateString())
        ->call('next')->assertHasNoErrors();
}

it('sends guests who ask for a quote to sign in', function (): void {
    $this->get(route('buyer.rfqs.create', ['product' => $this->product->id]))->assertRedirect(route('login'));
});

it('fills in the product and supplier, then publishes to that supplier alone', function (): void {
    reachReview(wizardFor($this->buyer, $this->product)
        ->assertSet('product_name', 'Corrugated box')
        ->assertSee($this->target->supplierProfile->company_name))
        ->call('next')->assertHasNoErrors();

    $rfq = Rfq::query()->sole();
    expect($rfq)->status->toBe(RfqStatus::Open)
        ->target_supplier_id->toBe($this->target->id)
        ->product_id->toBe($this->product->id);

    Notification::assertSentTo($this->target, fn (PlatformNotification $sent): bool => $sent->event === 'rfq_addressed_to_you');
    Notification::assertNotSentTo($this->bystander, PlatformNotification::class);

    $this->get(route('rfqs.index'))->assertDontSee('Corrugated box');
    $this->actingAs($this->bystander)->get(route('supplier.feed'))->assertDontSee('Corrugated box');
    expect($this->get(route('supplier.rfqs.show', $rfq))->status())->toBeIn([403, 404]);
    $this->actingAs($this->target)->get(route('supplier.feed'))->assertSee('Corrugated box')->assertSee(__('marketplace.addressed_to_you'));
    $this->get(route('supplier.rfqs.show', $rfq))->assertOk()->assertDontSee([$this->buyer->phone, $this->buyer->email]);
});

it('lets the buyer open the request to everyone instead', function (): void {
    reachReview(wizardFor($this->buyer, $this->product)->call('makePublic'))->call('next')->assertHasNoErrors();

    expect(Rfq::query()->sole()->isTargeted())->toBeFalse();
    $this->get(route('rfqs.index'))->assertSee('Corrugated box');
});

it('does not publish to a supplier who has been suspended meanwhile', function (): void {
    $wizard = reachReview(wizardFor($this->buyer, $this->product));
    $this->target->update(['status' => 'suspended']);

    $wizard->call('next')->assertHasErrors('target');
    expect(Rfq::query()->where('status', RfqStatus::Open)->exists())->toBeFalse();
});

it('does not let a buyer address their own company', function (): void {
    $self = User::factory()->buyer()->create(['email' => $this->target->email]);

    wizardFor($self, $this->product)->assertRedirect(route('products.show', $this->product));
});

it('lets the buyer ask for one sample and the supplier answer', function (): void {
    $rfq = Rfq::factory()->create(['buyer_id' => $this->buyer->id]);
    $quote = Quote::factory()->create(['rfq_id' => $rfq->id, 'supplier_id' => $this->target->id]);

    $page = Livewire::actingAs($this->buyer)->test('buyer.rfq-quotes', ['rfq' => $rfq])->call('requestSample', $quote->id);
    expect($quote->fresh()->sample_status)->toBe(SampleStatus::Requested);
    Notification::assertSentTo($this->target, fn (PlatformNotification $sent): bool => $sent->event === 'sample_requested');
    $page->call('requestSample', $quote->id)->assertForbidden();

    $this->actingAs($this->bystander)->patch(route('supplier.quotes.sample', $quote), ['accept' => 1])->assertForbidden();
    $this->actingAs($this->target)->get(route('supplier.quotes.index'))->assertOk()->assertSee(__('marketplace.sample_asked'));
    $this->patch(route('supplier.quotes.sample', $quote), ['accept' => 1])->assertRedirect();

    expect($quote->fresh()->sample_status)->toBe(SampleStatus::Accepted);
    Notification::assertSentTo($this->buyer, fn (PlatformNotification $sent): bool => $sent->event === 'sample_accepted');
});
