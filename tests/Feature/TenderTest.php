<?php

use App\Enums\AdminPermission;
use App\Enums\TenderApplicationStatus;
use App\Enums\TenderDepositStatus;
use App\Filament\Resources\TenderApplications\Pages\ListTenderApplications;
use App\Filament\Resources\Tenders\Pages\ListTenders;
use App\Models\Category;
use App\Models\Governorate;
use App\Models\Payment;
use App\Models\SupplierDocument;
use App\Models\Tender;
use App\Models\TenderApplication;
use App\Models\User;
use App\Notifications\PlatformNotification;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    seedReferenceData();
    Storage::fake(config('filesystems.documents_disk'));
    Notification::fake();

    $this->supplier = User::factory()->supplier()->create();
    $this->tender = Tender::factory()->create(['number' => 'T-100', 'title_ar' => 'توريد أدوات مكتبية']);
});

/**
 * @return array<string, mixed>
 */
function tenderInput(Tender $tender): array
{
    return [
        'tender_number' => $tender->number,
        'company_name' => 'Nile Packaging',
        'commercial_reg_no' => '12345',
        'tax_number' => '555-666-777',
        'contact_name' => 'Owner',
        'contact_phone' => '01012345678',
        'contact_email' => 'owner@factory.test',
        'documents' => [UploadedFile::fake()->create('register.pdf', 100, 'application/pdf')],
    ];
}

it('lists open tenders publicly and hides drafts', function (): void {
    Tender::factory()->unpublished()->create(['title_ar' => 'مسودة سرية']);
    Tender::factory()->closed()->create(['title_ar' => 'مناقصة منتهية']);

    $this->get(route('tenders.index'))->assertOk()->assertSee('توريد أدوات مكتبية')->assertDontSee(['مسودة سرية', 'مناقصة منتهية']);
    $this->get(route('splash'))->assertOk()->assertSee('توريد أدوات مكتبية');
    $this->get(route('tenders.show', $this->tender))->assertOk()->assertSee('T-100');
    $this->get(route('tenders.show', Tender::factory()->unpublished()->create()))->assertNotFound();
});

it('takes one application from a supplier, with private documents', function (): void {
    $admin = User::factory()->limitedAdmin(AdminPermission::Tenders)->create();
    $otherAdmin = User::factory()->limitedAdmin(AdminPermission::Content)->create();

    $this->get(route('supplier.tenders.apply', $this->tender))->assertRedirect(route('login'));
    $this->actingAs($this->supplier)->get(route('supplier.tenders.apply', $this->tender))->assertOk()->assertSee('T-100');
    $this->post(route('supplier.tenders.store', $this->tender), tenderInput($this->tender))->assertRedirect(route('supplier.tenders.index'));
    $this->post(route('supplier.tenders.store', $this->tender), tenderInput($this->tender))->assertRedirect(route('tenders.show', $this->tender));

    $application = TenderApplication::query()->sole();
    expect($application)->status->toBe(TenderApplicationStatus::New)->deposit_status->toBe(TenderDepositStatus::Pending);
    Notification::assertSentTo($admin, PlatformNotification::class);
    Notification::assertNotSentTo($otherAdmin, PlatformNotification::class);

    $url = route('tender-applications.document', [$application, $application->getFirstMedia('documents')->id]);
    $this->get(route('supplier.tenders.index'))->assertOk()->assertSee('T-100');
    $this->get($url)->assertOk();
    $this->actingAs($admin)->get($url)->assertOk();
    $this->actingAs($otherAdmin)->get($url)->assertForbidden();
    $this->actingAs(User::factory()->supplier()->create())->get($url)->assertForbidden();
});

it('refuses applications after the deadline or without documents', function (): void {
    $closed = Tender::factory()->closed()->create();

    $this->actingAs($this->supplier)->post(route('supplier.tenders.store', $closed), tenderInput($closed))->assertRedirect(route('tenders.show', $closed));
    $this->post(route('supplier.tenders.store', $this->tender), [...tenderInput($this->tender), 'documents' => []])->assertSessionHasErrors('documents');
    $this->post(route('supplier.tenders.store', $this->tender), [...tenderInput($this->tender), 'tender_number' => 'T-999'])->assertSessionHasErrors('tender_number');

    expect(TenderApplication::query()->count())->toBe(0);
});

it('lets an admin create a tender with its booklet', function (): void {
    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ListTenders::class)
        ->callAction(TestAction::make('create')->table(), [
            'number' => 'T-200',
            'deadline_at' => now()->addMonth(),
            'title_ar' => 'توريد أجهزة',
            'entity_ar' => 'وزارة',
            'category_id' => Category::query()->whereNull('parent_id')->value('id'),
            'governorate_id' => Governorate::query()->value('id'),
            'booklet' => UploadedFile::fake()->create('booklet.pdf', 100, 'application/pdf'),
            'is_published' => true,
        ])
        ->assertHasNoFormErrors();

    $tender = Tender::query()->where('number', 'T-200')->sole();
    expect($tender->hasMedia('booklet'))->toBeTrue();
    auth()->logout();
    $this->get(route('tenders.booklet', $tender))->assertOk();
    $tender->update(['is_published' => false]);
    $this->get(route('tenders.booklet', $tender))->assertNotFound();
});

it('lets an admin move an application along and tells the supplier', function (): void {
    $application = TenderApplication::factory()->create(['supplier_id' => $this->supplier->id, 'tender_id' => $this->tender->id]);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ListTenderApplications::class)
        ->assertCanSeeTableRecords([$application])
        ->callAction(TestAction::make('review')->table($application), [
            'status' => 'under_review', 'deposit_status' => 'received', 'admin_note' => 'Received your file',
        ])
        ->assertHasNoFormErrors();

    expect($application->fresh())->status->toBe(TenderApplicationStatus::UnderReview)->deposit_status->toBe(TenderDepositStatus::Received);
    Notification::assertSentTo($this->supplier, fn (PlatformNotification $sent): bool => $sent->event === 'tender_status_changed');
});

it('attaches approved documents from the profile without a new upload', function (): void {
    $profile = $this->supplier->supplierProfile;
    $attachFile = fn (SupplierDocument $document) => $document->addMedia(UploadedFile::fake()->create('registration.pdf', 50, 'application/pdf'))->toMediaCollection('file');
    $approved = SupplierDocument::factory()->accepted()->for($profile)->create();
    $unreviewed = SupplierDocument::factory()->for($profile)->create(['type' => 'tax_card']);
    $foreign = SupplierDocument::factory()->accepted()->for(User::factory()->supplier()->create()->supplierProfile)->create();
    collect([$approved, $unreviewed, $foreign])->each($attachFile);
    $input = [...tenderInput($this->tender), 'documents' => []];

    $this->actingAs($this->supplier)->get(route('supplier.tenders.apply', $this->tender))->assertOk()
        ->assertSee('value="'.$approved->id.'"', false)
        ->assertDontSee('value="'.$unreviewed->id.'"', false);
    foreach ([$unreviewed, $foreign] as $document) {
        $this->post(route('supplier.tenders.store', $this->tender), [...$input, 'saved_document_ids' => [$document->id]])
            ->assertSessionHasErrors('saved_document_ids.0');
    }
    $this->post(route('supplier.tenders.store', $this->tender), [...$input, 'saved_document_ids' => [$approved->id]])
        ->assertRedirect(route('supplier.tenders.index'));

    $copy = TenderApplication::query()->sole()->getFirstMedia('documents');
    expect($copy->disk)->toBe(config('filesystems.documents_disk'))
        ->and($approved->fresh()->hasMedia('file'))->toBeTrue();
});

it('takes no deposit online while the payment rules await approval', function (): void {
    $this->actingAs($this->supplier)->get(route('supplier.tenders.apply', $this->tender))->assertOk()->assertSee(__('tenders.deposit_hint'));
    $this->post(route('supplier.tenders.store', $this->tender), tenderInput($this->tender))->assertRedirect(route('supplier.tenders.index'));

    expect(Payment::query()->count())->toBe(0)
        ->and(TenderApplication::query()->sole()->deposit_status)->toBe(TenderDepositStatus::Pending);
});
