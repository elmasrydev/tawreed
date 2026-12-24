<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\SupplierProfile;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\PlatformNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    seedReferenceData();
    Storage::fake('public');

    $this->supplier = User::factory()->supplier()->create();
    $this->profile = $this->supplier->supplierProfile;
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function productInput(array $overrides = []): array
{
    return [
        'name' => 'Corrugated box',
        'description' => 'Five-layer corrugated box, 40 x 30 x 30 cm.',
        'category_id' => Category::query()->whereNull('parent_id')->value('id'),
        'unit_id' => Unit::query()->value('id'),
        'price' => '100',
        'available_quantity' => '5000',
        'min_order_quantity' => '50',
        'lead_time_days' => '5',
        'is_active' => '1',
        'images' => [UploadedFile::fake()->image('box.jpg', 800, 600)],
        ...$overrides,
    ];
}

it('lets a supplier add, edit and delete a product', function (): void {
    $this->actingAs($this->supplier)->get(route('supplier.products.create'))->assertOk();
    $this->post(route('supplier.products.store'), productInput())->assertRedirect(route('supplier.products.index'));

    $product = $this->profile->products()->sole();
    expect($product->getMedia('images'))->toHaveCount(1);

    $this->get(route('supplier.products.index'))->assertOk()->assertSee('Corrugated box');
    $this->get(route('supplier.products.edit', $product))->assertOk()->assertSee('Corrugated box');
    $this->put(route('supplier.products.update', $product), productInput(['name' => 'Stronger box', 'images' => null]))
        ->assertRedirect(route('supplier.products.index'));

    expect($product->fresh())->name->toBe('Stronger box')
        ->and($product->fresh()->getMedia('images'))->toHaveCount(1);

    $this->delete(route('supplier.products.destroy', $product))->assertRedirect();
    $this->assertSoftDeleted($product);
});

it('keeps a supplier away from products of another company', function (): void {
    $other = Product::factory()->create();

    $this->actingAs($this->supplier)->get(route('supplier.products.edit', $other))->assertForbidden();
    $this->put(route('supplier.products.update', $other), productInput())->assertForbidden();
    $this->delete(route('supplier.products.destroy', $other))->assertForbidden();
});

it('refuses invalid products', function (array $input, string $field): void {
    $this->actingAs($this->supplier)
        ->post(route('supplier.products.store'), productInput($input))
        ->assertSessionHasErrors($field);
})->with([
    'a phone number in the description' => [['description' => 'Great boxes, call 01012345678 to order now'], 'description'],
    'an arabic-digit phone number' => [['description' => 'للطلب اتصل على ٠١٠١٢٣٤٥٦٧٨ في أي وقت'], 'description'],
    'an email in the name' => [['name' => 'Box sales@factory.com'], 'name'],
    'a discount above the price' => [['discount_price' => '120', 'discount_ends_at' => '2999-01-01'], 'discount_price'],
    'a discount without an end' => [['discount_price' => '80'], 'discount_ends_at'],
    'a discount that already ended' => [['discount_price' => '80', 'discount_ends_at' => '2020-01-01'], 'discount_ends_at'],
    'no images' => [['images' => null], 'images'],
]);

it('must keep at least one image when others are removed', function (): void {
    $this->actingAs($this->supplier)->post(route('supplier.products.store'), productInput());
    $product = $this->profile->products()->sole();

    $this->put(route('supplier.products.update', $product), productInput([
        'images' => null,
        'remove_images' => [$product->getFirstMedia('images')->id],
    ]))->assertSessionHasErrors('images');

    expect($product->fresh()->getMedia('images'))->toHaveCount(1);
});

it('tells admins about a new discount once', function (): void {
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $input = productInput(['discount_price' => '75', 'discount_ends_at' => now()->addWeek()->toDateString()]);

    $this->actingAs($this->supplier)->post(route('supplier.products.store'), $input);
    $product = $this->profile->products()->sole();
    $this->put(route('supplier.products.update', $product), [...$input, 'images' => null, 'name' => 'Renamed box']);

    Notification::assertSentToTimes($admin, PlatformNotification::class, 1);
    Notification::assertSentTo($admin, fn (PlatformNotification $sent): bool => $sent->event === 'admin_product_discounted' && $sent->params['percent'] === 25);
});

it('shows a discount until the end of its last day, then the normal price', function (): void {
    $product = Product::factory()->discounted()->for($this->profile)->create(['name' => 'Discounted box', 'discount_ends_at' => now()->toDateString()]);

    $this->travelTo(now()->endOfDay()->subMinute());
    $this->get(route('splash'))->assertOk()->assertSeeInOrder(['data-testid="latest-offers"', 'Discounted box'], false);
    expect($product->currentPrice())->toBe(150.0);

    $this->travel(2)->minutes();
    $this->get(route('splash'))->assertOk()->assertDontSee('latest-offers');
    expect($product->fresh()->currentPrice())->toBe(200.0);
    $this->get(route('products.show', $product))->assertOk()->assertSee('200')->assertDontSee('150');
});

it('shows only public products and filters them', function (): void {
    $visible = Product::factory()->for($this->profile)->create(['name' => 'Visible box']);
    $discounted = Product::factory()->discounted()->for($this->profile)->create(['name' => 'Cheaper box']);
    Product::factory()->inactive()->for($this->profile)->create(['name' => 'Switched off']);
    $hidden = Product::factory()->for($this->profile)->create(['name' => 'Taken down']);
    $hidden->forceFill(['hidden_at' => now()])->save();
    $unverified = Product::factory()->create(['name' => 'From unverified', 'supplier_profile_id' => User::factory()->has(SupplierProfile::factory()->pending(), 'supplierProfile')->create(['role' => UserRole::Supplier])->supplierProfile->id]);

    $this->get(route('products.index'))->assertOk()
        ->assertSee(['Visible box', 'Cheaper box'])
        ->assertDontSee(['Switched off', 'Taken down', 'From unverified']);
    $this->get(route('products.index', ['offers' => 1]))->assertSee('Cheaper box')->assertDontSee('Visible box');
    $this->get(route('products.index', ['q' => 'Visible']))->assertSee('Visible box')->assertDontSee('Cheaper box');

    $this->get(route('products.show', $hidden))->assertNotFound();
    $this->get(route('products.show', $unverified))->assertNotFound();
    $this->actingAs($this->supplier)->get(route('products.show', $hidden))->assertOk();
});
