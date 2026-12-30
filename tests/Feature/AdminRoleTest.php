<?php

use App\Enums\AdminAbility;
use App\Enums\AdminPermission;
use App\Enums\VerificationStatus;
use App\Filament\Resources\AdminRoles\AdminRoleResource;
use App\Filament\Resources\AdminRoles\Pages\ListAdminRoles;
use App\Filament\Resources\Banners\Pages\ListBanners;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Rfqs\Pages\ListRfqs;
use App\Filament\Resources\Subscriptions\Pages\ListSubscriptions;
use App\Filament\Resources\SupplierProfiles\Pages\EditSupplierProfile;
use App\Filament\Resources\SupplierProfiles\Pages\ListSupplierProfiles;
use App\Filament\Resources\SupplierProfiles\Pages\ViewSupplierProfile;
use App\Filament\Resources\SupplierProfiles\RelationManagers\DocumentsRelationManager;
use App\Filament\Resources\SupplierProfiles\RelationManagers\PortfolioItemsRelationManager;
use App\Filament\Resources\TenderApplications\Pages\ListTenderApplications;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Widgets\MarketplaceStats;
use App\Models\AdminRole;
use App\Models\Banner;
use App\Models\PortfolioItem;
use App\Models\Product;
use App\Models\Rfq;
use App\Models\Subscription;
use App\Models\SupplierDocument;
use App\Models\TenderApplication;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    seedReferenceData();
    Storage::fake('public');
    Storage::fake(config('filesystems.documents_disk'));

    $this->profile = User::factory()->supplier()->create()->supplierProfile;
});

function adminAs(string $role): User
{
    return User::factory()->adminWithRole(AdminRole::query()->where('name_en', $role)->sole())->create();
}

it('starts with the operations, finance and read-only roles', function (string $role, array $can, array $cannot): void {
    $admin = adminAs($role);
    $allows = fn (array $grant): bool => $admin->hasAdminPermission($grant[0], $grant[1]);

    expect(array_filter($can, fn (array $grant): bool => ! $allows($grant)))->toBe([])
        ->and(array_filter($cannot, $allows))->toBe([])
        ->and($admin->isSuperAdmin())->toBeFalse();
})->with([
    'operations' => ['Operations',
        [[AdminPermission::Suppliers, AdminAbility::Approve], [AdminPermission::Suppliers, AdminAbility::ViewSensitive], [AdminPermission::Tenders, AdminAbility::Create]],
        [[AdminPermission::Billing, AdminAbility::View], [AdminPermission::Rfqs, AdminAbility::Delete], [AdminPermission::Content, AdminAbility::Delete]]],
    'finance' => ['Finance',
        [[AdminPermission::Billing, AdminAbility::Create], [AdminPermission::Billing, AdminAbility::Approve]],
        [[AdminPermission::Suppliers, AdminAbility::View], [AdminPermission::Billing, AdminAbility::Delete]]],
    'read-only' => ['Read-Only',
        [[AdminPermission::Suppliers, AdminAbility::View], [AdminPermission::Tenders, AdminAbility::View]],
        [[AdminPermission::Suppliers, AdminAbility::Edit], [AdminPermission::Suppliers, AdminAbility::ViewSensitive], [AdminPermission::Billing, AdminAbility::View]]],
]);

it('gives an admin without a role nothing', function (): void {
    $admin = User::factory()->admin()->create(['is_super_admin' => false]);

    $this->actingAs($admin)->get('/admin')->assertOk();
    $this->get('/admin/users')->assertForbidden();
});

it('includes viewing with any other permission and drops ones a section does not have', function (): void {
    $role = AdminRole::factory()->create(['permissions' => ['reports' => ['delete'], 'tenders' => ['edit'], 'nonsense' => ['view']]]);

    expect($role->fresh()->permissions)->toBe(['tenders' => ['view', 'edit']]);
});

it('lets a super admin configure a role, effective at once', function (): void {
    $admin = adminAs('Read-Only');
    $role = $admin->adminRole;
    $this->actingAs($admin)->get('/admin/plans')->assertForbidden();

    Livewire::actingAs(User::factory()->admin()->create())->test(ListAdminRoles::class)
        ->callAction(TestAction::make('edit')->table($role), ['permissions' => ['billing' => ['view']]])
        ->assertHasNoFormErrors()
        ->assertActionHidden(TestAction::make('delete')->table($role));

    $this->actingAs($admin->fresh())->get('/admin/plans')->assertOk();
});

it('keeps roles out of reach of every other admin', function (): void {
    $this->actingAs(User::factory()->limitedAdmin(...AdminPermission::cases())->create())
        ->get(AdminRoleResource::getUrl())->assertForbidden();
});

it('lets a read-only admin look but not touch', function (): void {
    $this->actingAs(adminAs('Read-Only'));
    $pending = User::factory()->supplier()->create()->supplierProfile;
    $pending->forceFill(['verification_status' => VerificationStatus::Pending])->save();
    $banner = Banner::factory()->create(['is_active' => true]);
    $document = SupplierDocument::factory()->for($this->profile)->create();
    $item = PortfolioItem::factory()->for($this->profile)->create();
    $relation = ['ownerRecord' => $this->profile, 'pageClass' => ViewSupplierProfile::class];

    $this->get('/admin/supplier-profiles')->assertOk();
    $this->get(EditSupplierProfile::getUrl(['record' => $this->profile]))->assertForbidden();
    $this->get('/admin/users/create')->assertForbidden();

    Livewire::test(ListSupplierProfiles::class)
        ->assertActionHidden('createSupplier')
        ->assertActionHidden(TestAction::make('approve')->table($pending))
        ->assertActionHidden(TestAction::make('edit')->table($pending));
    Livewire::test(ViewSupplierProfile::class, ['record' => $this->profile->getRouteKey()])
        ->assertActionHidden('revoke')->assertActionHidden('suspend')->assertActionHidden('editAccount');
    Livewire::test(DocumentsRelationManager::class, $relation)
        ->assertActionHidden(TestAction::make('upload')->table())
        ->assertActionHidden(TestAction::make('accept_document')->table($document));
    Livewire::test(PortfolioItemsRelationManager::class, $relation)->assertActionHidden(TestAction::make('delete')->table($item));
    Livewire::test(ListUsers::class)->assertActionHidden(TestAction::make('toggleSuspension')->table($this->profile->user));
    Livewire::test(ListProducts::class)->assertActionHidden(TestAction::make('toggleVisibility')->table(Product::factory()->create()));
    Livewire::test(ListRfqs::class)->assertActionHidden(TestAction::make('delete')->table(Rfq::factory()->create()));
    Livewire::test(ListTenderApplications::class)->assertActionHidden(TestAction::make('review')->table(TenderApplication::factory()->create()));
    Livewire::test(ListBanners::class)
        ->assertActionHidden(TestAction::make('create')->table())
        ->call('updateTableColumnState', 'is_active', (string) $banner->id, false);

    expect($banner->fresh()->is_active)->toBeTrue();
});

it('lets an admin who may edit use the switches in a table', function (): void {
    $banner = Banner::factory()->create(['is_active' => true]);

    Livewire::actingAs(adminAs('Operations'))->test(ListBanners::class)
        ->call('updateTableColumnState', 'is_active', (string) $banner->id, false);

    expect($banner->fresh()->is_active)->toBeFalse();
});

it('ignores a forged call to an action the role does not allow', function (): void {
    $product = Product::factory()->create();

    Livewire::actingAs(adminAs('Read-Only'))->test(ListProducts::class)
        ->call('mountAction', 'toggleVisibility', [], ['table' => true, 'recordKey' => (string) $product->id])
        ->call('callMountedAction');

    expect($product->fresh()->isHiddenByAdmin())->toBeFalse();
});

it('opens private files only for admins cleared for sensitive documents', function (): void {
    $document = SupplierDocument::factory()->for($this->profile)->create();
    $document->addMedia(UploadedFile::fake()->create('c.pdf', 20, 'application/pdf'))->toMediaCollection('file');
    $application = TenderApplication::factory()->create();
    $media = $application->addMedia(UploadedFile::fake()->create('t.pdf', 20, 'application/pdf'))->toMediaCollection('documents');
    $urls = [route('supplier-documents.show', $document), route('tender-applications.document', [$application, $media->id])];

    foreach ($urls as $url) {
        $this->actingAs(adminAs('Operations'))->get($url)->assertOk();
        $this->actingAs(adminAs('Read-Only'))->get($url)->assertForbidden();
        $this->actingAs(adminAs('Finance'))->get($url)->assertForbidden();
    }
});

it('separates billing work from billing decisions and hides revenue from others', function (): void {
    $clerk = User::factory()->adminWithRole(AdminRole::factory()->create(['permissions' => ['billing' => ['create']]]))->create();
    $subscription = Subscription::factory()->create();

    Livewire::actingAs($clerk)->test(ListSubscriptions::class)
        ->assertActionVisible(TestAction::make('recordPayment')->table())
        ->assertActionHidden(TestAction::make('grantPlan')->table())
        ->assertActionHidden(TestAction::make('cancel')->table($subscription))
        ->assertActionHidden(TestAction::make('extend')->table($subscription));

    Livewire::actingAs(adminAs('Finance'))->test(MarketplaceStats::class)->assertSee(__('admin.monthly_revenue'));
    Livewire::actingAs(adminAs('Operations'))->test(MarketplaceStats::class)->assertDontSee(__('admin.monthly_revenue'));
});

it('does not let a user editor change a supplier\'s standing', function (): void {
    $editor = User::factory()->adminWithRole(AdminRole::factory()->create(['permissions' => ['users' => ['edit']]]))->create();
    $supplier = $this->profile->user;

    Livewire::actingAs($editor)->test(ListUsers::class)
        ->assertActionHidden(TestAction::make('toggleSuspension')->table($supplier))
        ->assertActionVisible(TestAction::make('toggleSuspension')->table(User::factory()->buyer()->create()));
    Livewire::test(EditUser::class, ['record' => $supplier->getRouteKey()])->assertFormFieldDisabled('status');
});

it('turns the old per-admin sections into roles and back', function (): void {
    // MySQL commits on schema changes, so the next test needs a clean database.
    RefreshDatabaseState::$migrated = false;
    $migration = require database_path('migrations/2026_12_30_100000_create_admin_roles_table.php');
    $admin = User::factory()->limitedAdmin(AdminPermission::Tenders, AdminPermission::Content)->create();

    $migration->down();
    expect(json_decode(DB::table('users')->find($admin->id)->admin_permissions))->toEqualCanonicalizing(['tenders', 'content']);

    $migration->up();
    $admin = User::find($admin->id);
    expect($admin->hasAdminPermission(AdminPermission::Tenders, AdminAbility::Delete))->toBeTrue()
        ->and($admin->hasAdminPermission(AdminPermission::Billing))->toBeFalse();
});
