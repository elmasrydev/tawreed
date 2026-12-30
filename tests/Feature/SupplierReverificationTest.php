<?php

use App\Actions\Admin\SaveSupplierProfile;
use App\Enums\AdminPermission;
use App\Enums\DocumentStatus;
use App\Enums\SupplierDocumentType;
use App\Enums\VerificationStatus;
use App\Filament\Resources\SupplierProfiles\Pages\EditSupplierProfile;
use App\Filament\Resources\SupplierProfiles\Pages\ViewSupplierProfile;
use App\Filament\Resources\SupplierProfiles\RelationManagers\DocumentsRelationManager;
use App\Models\AdminRole;
use App\Models\Category;
use App\Models\Governorate;
use App\Models\Rfq;
use App\Models\User;
use App\Notifications\PlatformNotification;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    seedReferenceData();
    Storage::fake('public');
    Storage::fake(config('filesystems.documents_disk'));
    Notification::fake();

    $this->supplier = User::factory()->supplier()->create();
    $this->profile = $this->supplier->supplierProfile;
    $this->profile->governorates()->attach(Governorate::query()->value('id'));
    $this->profile->forceFill(['first_verified_at' => now()->subMonth()])->save();
    acceptRequiredDocuments($this->profile);
    $this->admin = User::factory()->admin()->create();
});

it('pauses the badge while a replaced mandatory document awaits approval', function (): void {
    $this->actingAs($this->supplier)->get(route('supplier.account', ['tab' => 'documents']))->assertSee(__('supplier.document_replace_confirm'));
    $this->get(route('companies.show', $this->profile))->assertOk();

    $this->post(route('supplier.documents.store'), ['type' => 'tax_card', 'file' => UploadedFile::fake()->create('new.pdf', 50, 'application/pdf')])
        ->assertSessionHas('status', __('supplier.document_uploaded_badge_paused'));

    expect($this->profile->fresh())->verification_status->toBe(VerificationStatus::Pending)->verified_at->toBeNull();
    $this->get(route('companies.show', $this->profile))->assertNotFound();

    $document = $this->profile->documents()->where('type', SupplierDocumentType::TaxCard)->sole();
    Livewire::actingAs($this->admin)->test(ViewSupplierProfile::class, ['record' => $this->profile->getRouteKey()])->assertActionDisabled('approve');
    Livewire::test(DocumentsRelationManager::class, ['ownerRecord' => $this->profile, 'pageClass' => ViewSupplierProfile::class])
        ->callAction(TestAction::make('accept_document')->table($document));
    Livewire::test(ViewSupplierProfile::class, ['record' => $this->profile->getRouteKey()])->callAction('approve');

    expect($this->profile->fresh()->isVerified())->toBeTrue();
});

it('keeps the badge when the logo is replaced', function (): void {
    $this->actingAs($this->supplier)->put(route('supplier.company.update'), [
        'company_name' => $this->profile->company_name,
        'name' => $this->supplier->name,
        'logo' => UploadedFile::fake()->image('logo.png'),
    ])->assertSessionHasNoErrors();

    expect($this->profile->fresh())->isVerified()->toBeTrue()->hasMedia('logo')->toBeTrue();
});

it('takes the badge away when an admin rejects a mandatory document', function (): void {
    $document = $this->profile->documents()->first();

    Livewire::actingAs($this->admin)
        ->test(DocumentsRelationManager::class, ['ownerRecord' => $this->profile, 'pageClass' => ViewSupplierProfile::class])
        ->callAction(TestAction::make('reject_document')->table($document), ['note' => 'Expired']);

    expect($this->profile->fresh()->verification_status)->toBe(VerificationStatus::Pending);
});

it('reviews a supplier again when an admin changes a verified number', function (): void {
    $edit = fn (array $data) => Livewire::actingAs($this->admin)
        ->test(EditSupplierProfile::class, ['record' => $this->profile->getRouteKey()])
        ->fillForm($data)->call('save')->assertHasNoFormErrors();

    $edit(['facility_address' => 'New street 5']);
    expect($this->profile->fresh()->isVerified())->toBeTrue();

    $edit(['tax_number' => '999-888-777']);

    $statuses = $this->profile->documents()->get()->mapWithKeys(fn ($document): array => [$document->type->value => $document->status]);
    expect($this->profile->fresh())->tax_number->toBe('999-888-777')->verification_status->toBe(VerificationStatus::Pending)
        ->and($statuses['tax_card'])->toBe(DocumentStatus::Pending)
        ->and($statuses['commercial_registration'])->toBe(DocumentStatus::Accepted);
    Notification::assertSentTo($this->supplier, fn (PlatformNotification $sent): bool => $sent->event === 'account_pending');
});

it('refuses a number change from an admin who may not approve suppliers', function (): void {
    $editor = User::factory()->adminWithRole(AdminRole::factory()->create(['permissions' => [AdminPermission::Suppliers->value => ['edit']]]))->create();

    Livewire::actingAs($editor)->test(EditSupplierProfile::class, ['record' => $this->profile->getRouteKey()])
        ->assertFormFieldDisabled('commercial_reg_no')->assertFormFieldDisabled('tax_number')
        ->fillForm(['company_name' => 'Renamed'])->call('save')->assertHasNoFormErrors();
    expect($this->profile->fresh())->company_name->toBe('Renamed')->isVerified()->toBeTrue();

    expect(fn () => app(SaveSupplierProfile::class)->handle($this->profile, ['tax_number' => '1'], $editor))->toThrow(AuthorizationException::class);
});

it('lets an admin revoke verification with a note the supplier sees', function (): void {
    Livewire::actingAs($this->admin)->test(ViewSupplierProfile::class, ['record' => $this->profile->getRouteKey()])
        ->callAction('revoke', ['note' => 'Registration under question']);

    expect($this->profile->fresh()->verification_status)->toBe(VerificationStatus::Pending);
    $this->actingAs($this->supplier->fresh())->get(route('supplier.account', ['tab' => 'documents']))->assertSee('Registration under question');
});

it('tells waiting buyers about a new supplier but not about one approved again', function (): void {
    $this->profile->categories()->sync(Category::query()->main()->pluck('id'));
    $rfq = Rfq::factory()->create(['governorate_id' => $this->profile->governorates()->value('governorates.id')]);
    $approve = fn () => Livewire::actingAs($this->admin)
        ->test(ViewSupplierProfile::class, ['record' => $this->profile->getRouteKey()])->callAction('approve');
    $isMatch = fn (PlatformNotification $sent): bool => $sent->event === 'supplier_matched';

    $this->profile->returnToReview();
    $approve();
    Notification::assertNotSentTo($rfq->buyer, $isMatch);

    $this->profile->refresh()->forceFill(['verification_status' => VerificationStatus::Pending, 'first_verified_at' => null])->save();
    $approve();
    Notification::assertSentTo($rfq->buyer, $isMatch);
});
