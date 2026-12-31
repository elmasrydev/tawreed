<?php

use App\Enums\UserRole;
use App\Enums\VatMode;
use App\Events\RfqPublished;
use App\Models\BusinessType;
use App\Models\Category;
use App\Models\Governorate;
use App\Models\Quote;
use App\Models\Rfq;
use App\Models\Subscription;
use App\Models\SupplierProfile;
use App\Models\User;
use App\Notifications\PlatformNotification;
use App\ViewModels\AnonymousRfq;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function (): void {
    seedReferenceData();

    $this->supplier = User::factory()->supplier()->create();
});

it('shows a request in the feed without any trace of the buyer', function (): void {
    $buyer = User::factory()->buyer()->create(['name' => 'Ahmed Samy']);
    $buyer->buyerProfile->update(['company_name' => 'Cafe City', 'company_address' => 'New Cairo']);

    Rfq::factory()->for($buyer, 'buyer')->create(['title' => 'Roasted espresso beans']);

    $response = $this->actingAs($this->supplier)->get(route('supplier.feed'));

    $response->assertOk()
        ->assertSee('Roasted espresso beans')
        ->assertDontSee('Cafe City')
        ->assertDontSee('New Cairo')
        ->assertDontSee('Ahmed Samy')
        ->assertDontSee($buyer->email)
        ->assertDontSee($buyer->phone);
});

it('describes the buyer only by entity type and governorate', function (): void {
    $buyer = User::factory()->buyer()->create();
    $buyer->buyerProfile->update([
        'business_type_id' => BusinessType::where('slug', 'restaurant-cafe')->value('id'),
        'company_name' => 'Cafe City',
    ]);

    // The label pairs the buyer's entity type with the request's delivery
    // governorate, which is the location a supplier actually needs.
    $rfq = Rfq::factory()->for($buyer, 'buyer')->create([
        'governorate_id' => Governorate::where('slug', 'cairo')->value('id'),
    ]);

    app()->setLocale('en');
    expect(AnonymousRfq::make($rfq->fresh(), $this->supplier)->buyerLabel())
        ->toBe('Restaurant / Café — Cairo');

    app()->setLocale('ar');
    expect(AnonymousRfq::make($rfq->fresh(), $this->supplier)->buyerLabel())
        ->toBe('مطعم / كافيه — القاهرة')
        ->not->toContain('Cafe City');
});

it('never exposes a competitor price or identity on the request page', function (): void {
    $rfq = Rfq::factory()->create();
    $rival = User::factory()->supplier()->create();
    $rival->supplierProfile->update(['company_name' => 'Nile Mills Co.']);

    Quote::factory()->for($rfq)->create([
        'supplier_id' => $rival->id,
        'total_price' => 89000,
        'unit_price' => 178,
    ]);

    $this->actingAs($this->supplier)
        ->get(route('supplier.rfqs.show', $rfq))
        ->assertOk()
        ->assertDontSee('Nile Mills Co.')
        ->assertDontSee('89,000')
        ->assertDontSee('178.00');
});

it('hides draft and expired requests from the feed', function (): void {
    Rfq::factory()->create(['title' => 'Open request']);
    Rfq::factory()->draft()->create(['title' => 'Draft request']);
    Rfq::factory()->expired()->create(['title' => 'Expired request']);

    $this->actingAs($this->supplier)
        ->get(route('supplier.feed'))
        ->assertSee('Open request')
        ->assertDontSee('Draft request')
        ->assertDontSee('Expired request');
});

it('filters the feed by category and governorate', function (): void {
    $beverages = Category::where('slug', 'beverages')->firstOrFail();
    $cement = Category::where('slug', 'building-materials')->firstOrFail();
    $cairo = Governorate::where('slug', 'cairo')->firstOrFail();
    $giza = Governorate::where('slug', 'giza')->firstOrFail();

    Rfq::factory()->create(['title' => 'Espresso beans', 'category_id' => $beverages->id, 'governorate_id' => $cairo->id]);
    Rfq::factory()->create(['title' => 'Portland cement', 'category_id' => $cement->id, 'governorate_id' => $giza->id]);

    $this->actingAs($this->supplier)
        ->get(route('supplier.feed', ['category' => $beverages->id]))
        ->assertSee('Espresso beans')
        ->assertDontSee('Portland cement');

    $this->actingAs($this->supplier)
        ->get(route('supplier.feed', ['governorate' => $giza->id]))
        ->assertSee('Portland cement')
        ->assertDontSee('Espresso beans');
});

it('lists requests outside the supplier categories and coverage areas', function (): void {
    $stationery = Category::where('slug', 'stationery')->firstOrFail();
    $beverages = Category::where('slug', 'beverages')->firstOrFail();
    $cairo = Governorate::where('slug', 'cairo')->firstOrFail();
    $giza = Governorate::where('slug', 'giza')->firstOrFail();

    $this->supplier->supplierProfile->categories()->attach($stationery);
    $this->supplier->supplierProfile->governorates()->attach($cairo);

    Rfq::factory()->create(['title' => 'Printed notebooks', 'category_id' => $stationery->id, 'governorate_id' => $cairo->id]);
    Rfq::factory()->create(['title' => 'Giza notebooks', 'category_id' => $stationery->id, 'governorate_id' => $giza->id]);
    Rfq::factory()->create(['title' => 'Cairo coffee beans', 'category_id' => $beverages->id, 'governorate_id' => $cairo->id]);
    Rfq::factory()->create(['title' => 'Addressed to a rival', 'category_id' => $stationery->id, 'governorate_id' => $cairo->id, 'target_supplier_id' => User::factory()->supplier()->create()->id]);

    $this->actingAs($this->supplier)
        ->get(route('supplier.feed'))
        ->assertOk()
        ->assertSee(['Printed notebooks', 'Giza notebooks', 'Cairo coffee beans', $beverages->name])
        ->assertDontSee('Addressed to a rival')
        ->assertViewHas('categoryCounts', fn (Collection $counts): bool => $counts[$stationery->id] === 2 && $counts[$beverages->id] === 1);

    expect($this->supplier->supplierProfile->categories()->pluck('categories.id')->all())->toBe([$stationery->id]);
});

it('accepts a quote on a request outside the supplier categories and coverage', function (): void {
    $this->supplier->supplierProfile->categories()->attach(Category::where('slug', 'stationery')->firstOrFail());
    $this->supplier->supplierProfile->governorates()->attach(Governorate::where('slug', 'cairo')->firstOrFail());

    $rfq = Rfq::factory()->create([
        'category_id' => Category::where('slug', 'beverages')->value('id'),
        'governorate_id' => Governorate::where('slug', 'giza')->value('id'),
    ]);

    expect(Gate::forUser($this->supplier)->allows('quote', $rfq))->toBeFalse();

    Subscription::factory()->create(['supplier_id' => $this->supplier->id]);
    $this->supplier = $this->supplier->fresh();

    $this->actingAs($this->supplier)->get(route('supplier.rfqs.show', $rfq))->assertOk()->assertSeeLivewire('supplier.submit-quote');

    Livewire::test('supplier.submit-quote', ['rfq' => $rfq])
        ->set([
            'unit_price' => '185',
            'total_price' => '92500',
            'min_order_qty' => '100',
            'vat_mode' => VatMode::Included->value,
            'delivery_cost' => '0',
            'expected_delivery_date' => now()->addWeeks(2)->toDateString(),
            'validity_days' => '10',
            'payment_terms' => '50% upfront',
        ])
        ->call('submit')
        ->assertHasNoErrors();

    expect($rfq->quotes()->where('supplier_id', $this->supplier->id)->exists())->toBeTrue();
});

it('refuses a quote on a request addressed to another supplier', function (): void {
    Subscription::factory()->create(['supplier_id' => $this->supplier->id]);
    $rfq = Rfq::factory()->create(['target_supplier_id' => User::factory()->supplier()->create()->id]);

    expect(Gate::forUser($this->supplier)->allows('quote', $rfq))->toBeFalse();
});

it('notifies only suppliers whose categories and coverage fit a new request', function (): void {
    Notification::fake();
    $stationery = Category::where('slug', 'stationery')->firstOrFail();
    $cairo = Governorate::where('slug', 'cairo')->firstOrFail();

    $this->supplier->supplierProfile->categories()->attach($stationery);
    $this->supplier->supplierProfile->governorates()->attach($cairo);
    $unrelated = User::factory()->supplier()->create();
    $unrelated->supplierProfile->categories()->attach(Category::where('slug', 'beverages')->firstOrFail());
    $unrelated->supplierProfile->governorates()->attach($cairo);

    RfqPublished::dispatch(Rfq::factory()->create(['category_id' => $stationery->id, 'governorate_id' => $cairo->id]));

    Notification::assertSentTo($this->supplier, fn (PlatformNotification $sent): bool => $sent->event === 'rfq_matching');
    Notification::assertNotSentTo($unrelated, PlatformNotification::class);
});

it('lets only a verified, subscribed supplier quote an open request', function (): void {
    $rfq = Rfq::factory()->create();

    $pending = User::factory()
        ->has(SupplierProfile::factory()->pending(), 'supplierProfile')
        ->create(['role' => UserRole::Supplier]);
    Subscription::factory()->create(['supplier_id' => $pending->id]);

    expect(Gate::forUser($this->supplier)->allows('quote', $rfq))->toBeFalse();

    Subscription::factory()->create(['supplier_id' => $this->supplier->id]);

    expect(Gate::forUser($this->supplier->fresh())->allows('quote', $rfq))->toBeTrue()
        ->and(Gate::forUser($pending)->allows('quote', $rfq))->toBeFalse();
});

it('refuses a second quote on the same request', function (): void {
    $rfq = Rfq::factory()->create();
    Quote::factory()->for($rfq)->create(['supplier_id' => $this->supplier->id]);

    expect(Gate::forUser($this->supplier)->allows('quote', $rfq->fresh()))->toBeFalse();
});

it('refuses a quote once the deadline has passed', function (): void {
    $closed = Rfq::factory()->create(['quote_deadline' => now()->subDay()]);

    expect(Gate::forUser($this->supplier)->allows('quote', $closed))->toBeFalse();
});

it('marks a request the supplier has already quoted', function (): void {
    $rfq = Rfq::factory()->create();
    Quote::factory()->for($rfq)->create(['supplier_id' => $this->supplier->id]);

    $view = AnonymousRfq::make($rfq->fresh()->load('quotes'), $this->supplier);

    expect($view->hasOwnQuote())->toBeTrue()
        ->and(AnonymousRfq::make($rfq->fresh()->load('quotes'), User::factory()->supplier()->create())->hasOwnQuote())
        ->toBeFalse();
});

it('keeps buyers out of the supplier feed', function (): void {
    $this->actingAs(User::factory()->buyer()->create())
        ->get(route('supplier.feed'))
        ->assertRedirect(route('buyer.home'));
});
