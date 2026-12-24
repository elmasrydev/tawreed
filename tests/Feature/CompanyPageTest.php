<?php

use App\Enums\AdminPermission;
use App\Enums\CompanyType;
use App\Enums\UserRole;
use App\Models\Governorate;
use App\Models\IndustrialZone;
use App\Models\Partnership;
use App\Models\Product;
use App\Models\SupplierProfile;
use App\Models\User;
use Database\Seeders\IndustrialZoneSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    seedReferenceData();
    $this->seed(IndustrialZoneSeeder::class);
    Storage::fake('public');
    Storage::fake(config('filesystems.documents_disk'));

    $this->supplier = User::factory()->supplier()->create(['phone' => '01011112222', 'email' => 'owner@factory.test']);
    $this->profile = $this->supplier->supplierProfile;
    $this->profile->update([
        'company_name' => 'Nile Packaging',
        'activity_description' => 'We make boxes.',
        'facility_address' => '12 Secret Street',
        'commercial_reg_no' => 'CR-998877',
        'tax_number' => 'TX-554433',
    ]);
});

it('shows a verified company without contact details or documents', function (): void {
    Product::factory()->for($this->profile)->create(['name' => 'Corrugated box']);

    $this->get(route('companies.show', $this->profile))->assertOk()
        ->assertSee(['Nile Packaging', 'We make boxes.', 'Corrugated box', __('marketplace.verified_company')])
        ->assertDontSee(['01011112222', 'owner@factory.test', '12 Secret Street', 'CR-998877', 'TX-554433']);
});

it('hides an old description that contains a phone number', function (): void {
    $this->profile->update(['activity_description' => 'Call us on 01011112222']);

    $this->get(route('companies.show', $this->profile))->assertOk()->assertDontSee('01011112222');
});

it('has no public page for unverified or suspended companies', function (): void {
    $this->get(route('companies.show', User::factory()->has(SupplierProfile::factory()->pending(), 'supplierProfile')->create(['role' => UserRole::Supplier])->supplierProfile))->assertNotFound();
    $this->get(route('companies.show', User::factory()->supplier()->suspended()->create()->supplierProfile))->assertNotFound();
});

it('keeps the catalogue private until an admin approves it', function (): void {
    $this->actingAs($this->supplier)
        ->post(route('supplier.catalog.store'), ['catalog' => UploadedFile::fake()->create('catalog.pdf', 200, 'application/pdf')])
        ->assertRedirect(route('supplier.account'));
    $this->get(route('supplier.catalog.show'))->assertOk();
    auth()->logout();

    $this->get(route('companies.catalog', $this->profile))->assertNotFound();
    $this->actingAs(User::factory()->limitedAdmin(AdminPermission::Content)->create())->get(route('companies.catalog', $this->profile))->assertNotFound();
    $this->actingAs(User::factory()->limitedAdmin(AdminPermission::Suppliers)->create())->get(route('companies.catalog', $this->profile))->assertOk();
    auth()->logout();

    $this->profile->fresh()->forceFill(['catalog_approved_at' => now()])->save();
    $this->get(route('companies.catalog', $this->profile))->assertOk();

    $this->actingAs($this->supplier->fresh())->post(route('supplier.catalog.store'), ['catalog' => UploadedFile::fake()->create('new.pdf', 200, 'application/pdf')]);
    expect($this->profile->fresh()->hasPublicCatalog())->toBeFalse();
});

it('saves the company type, base and logo, and rejects a zone elsewhere', function (): void {
    $zone = IndustrialZone::query()->firstOrFail();
    $elsewhere = Governorate::query()->whereKeyNot($zone->governorate_id)->firstOrFail();
    $input = ['company_name' => 'Nile Packaging', 'name' => 'Owner', 'company_type' => 'factory', 'industrial_zone_id' => $zone->id];

    $this->actingAs($this->supplier)->get(route('supplier.account', ['edit' => 1]))->assertOk();
    $this->put(route('supplier.company.update'), [...$input, 'governorate_id' => $elsewhere->id])->assertSessionHasErrors('industrial_zone_id');
    $this->put(route('supplier.company.update'), [...$input, 'governorate_id' => $zone->governorate_id, 'logo' => UploadedFile::fake()->image('logo.png')])->assertSessionHasNoErrors();

    expect($this->profile->fresh())
        ->company_type->toBe(CompanyType::Factory)
        ->industrial_zone_id->toBe($zone->id)
        ->and($this->profile->fresh()->hasMedia('logo'))->toBeTrue();
});

it('counts and lists companies by governorate, zone, sector and type', function (): void {
    $giza = Governorate::query()->where('slug', 'giza')->firstOrFail();
    $zone = IndustrialZone::query()->where('slug', '6th-of-october')->firstOrFail();
    $this->profile->update(['governorate_id' => $giza->id, 'industrial_zone_id' => $zone->id, 'company_type' => CompanyType::Factory]);
    $other = User::factory()->supplier()->create()->supplierProfile;
    $other->update(['company_name' => 'Delta Trading', 'governorate_id' => $giza->id]);

    $this->get(route('governorates.index'))->assertOk()->assertSee('OpenStreetMap')->assertSee('giza');

    $page = $this->get(route('governorates.show', $giza))->assertOk()->assertSee(['Nile Packaging', 'Delta Trading']);
    expect($page->viewData('counts'))->toMatchArray(['suppliers' => 1, 'factories' => 1]);

    $this->get(route('governorates.show', [$giza, 'type' => 'factory']))->assertSee('Nile Packaging')->assertDontSee('Delta Trading');
    $this->get(route('governorates.index', ['zone' => $zone->slug]))->assertSee('Nile Packaging')->assertDontSee('Delta Trading');
    $this->get(route('governorates.show', Governorate::query()->where('slug', 'aswan')->firstOrFail()))->assertDontSee('Nile Packaging');
});

it('draws a shape for every governorate', function (): void {
    expect(array_keys(config('egypt_map.governorates')))
        ->toEqualCanonicalizing(Governorate::query()->pluck('slug')->all());
});

it('shows current partners by priority and links to their page', function (): void {
    Partnership::factory()->create(['user_id' => $this->supplier->id, 'priority' => 1]);
    $buyer = User::factory()->buyer()->create();
    $buyer->buyerProfile->update(['company_name' => 'Grand Hotel']);
    $buyerPartnership = Partnership::factory()->create(['user_id' => $buyer->id, 'priority' => 5, 'description_ar' => 'سلسلة فنادق']);
    $ended = User::factory()->supplier()->create();
    $ended->supplierProfile->update(['company_name' => 'Ended Partner']);
    Partnership::factory()->create(['user_id' => $ended->id, 'ends_on' => now()->subDay()]);

    $this->get(route('splash'))->assertOk()
        ->assertSeeInOrder(['data-testid="partners"', 'Grand Hotel', 'Nile Packaging'], false)
        ->assertSee(route('companies.show', $this->profile))
        ->assertDontSee('Ended Partner');
    $this->get(route('partners.show', $buyerPartnership))->assertOk()->assertSee('Grand Hotel')->assertDontSee([$buyer->email, $buyer->phone]);

    $buyerPartnership->update(['is_active' => false]);
    $this->get(route('partners.show', $buyerPartnership))->assertNotFound();
});
