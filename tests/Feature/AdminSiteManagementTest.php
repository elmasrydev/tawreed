<?php

use App\Enums\AdminPermission;
use App\Enums\SubscriptionStatus;
use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\VisitReport;
use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Filament\Resources\Banners\BannerResource;
use App\Filament\Resources\Banners\Pages\ListBanners;
use App\Filament\Resources\IndustrialZones\Pages\ListIndustrialZones;
use App\Filament\Resources\Initiatives\Pages\ListInitiatives;
use App\Filament\Resources\Partnerships\Pages\ListPartnerships;
use App\Filament\Resources\Plans\Pages\ListPlans;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Subscriptions\Pages\ListSubscriptions;
use App\Filament\Resources\SupplierProfiles\Pages\ViewSupplierProfile;
use App\Filament\Resources\SupplierProfiles\SupplierProfileResource;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\ActivityLog;
use App\Models\AdminRole;
use App\Models\Banner;
use App\Models\Governorate;
use App\Models\IndustrialZone;
use App\Models\Initiative;
use App\Models\Partnership;
use App\Models\Plan;
use App\Models\Product;
use App\Models\SiteVisit;
use App\Models\User;
use App\Services\VisitRecorder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function (): void {
    seedReferenceData();
    Storage::fake('public');

    $this->admin = User::factory()->admin()->create();
});

it('opens every admin screen for a super admin', function (string $url): void {
    Banner::factory()->create();
    Product::factory()->discounted()->create();
    Partnership::factory()->create();
    Initiative::factory()->create();

    $this->actingAs($this->admin)->get("/admin/{$url}")->assertOk();
})->with([
    '', 'banners', 'admin-roles', 'partnerships', 'initiatives', 'industrial-zones', 'products', 'plans', 'tenders',
    'tender-applications', 'activity-logs', 'visit-report', 'profile', 'users', 'subscriptions',
]);

it('limits an admin to the sections they were given', function (): void {
    $editor = User::factory()->limitedAdmin(AdminPermission::Content)->create();

    $this->actingAs($editor)->get('/admin')->assertOk();
    $this->get(BannerResource::getUrl())->assertOk();
    foreach ([SupplierProfileResource::getUrl(), UserResource::getUrl(), ActivityLogResource::getUrl(), '/admin/visit-report', '/admin/plans', '/admin/payments', '/admin/rfqs', '/admin/reports', '/admin/categories'] as $url) {
        $this->get($url)->assertForbidden();
    }
    $this->get(SupplierProfileResource::getUrl('view', ['record' => User::factory()->supplier()->create()->supplierProfile]))->assertForbidden();
});

it('keeps admin accounts out of reach of other admins', function (): void {
    $userAdmin = User::factory()->limitedAdmin(AdminPermission::Users)->create();

    Livewire::actingAs($userAdmin)->test(ListUsers::class)->assertCanNotSeeTableRecords([$this->admin]);
    $this->get(UserResource::getUrl('edit', ['record' => $this->admin]))->assertNotFound();
});

it('lets a super admin choose the role of another admin', function (): void {
    $other = User::factory()->limitedAdmin()->create(['phone' => '01012345678']);
    $role = AdminRole::factory()->create(['permissions' => ['tenders' => ['view'], 'content' => ['view']]]);

    Livewire::actingAs($this->admin)->test(EditUser::class, ['record' => $other->getRouteKey()])
        ->fillForm(['is_super_admin' => false, 'admin_role_id' => $role->id])
        ->call('save')->assertHasNoFormErrors();

    expect($other->fresh()->hasAdminPermission(AdminPermission::Tenders))->toBeTrue()
        ->and($other->fresh()->hasAdminPermission(AdminPermission::Billing))->toBeFalse();
});

it('adds a banner that shows on the landing page and rejects script links', function (): void {
    $input = ['image_path' => UploadedFile::fake()->image('b.jpg', 1800, 600), 'title_ar' => 'عرض العام', 'button_label_ar' => 'شاهد', 'is_active' => true];

    Livewire::actingAs($this->admin)->test(ListBanners::class)
        ->callAction(TestAction::make('create')->table(), [...$input, 'button_url' => 'javascript:alert(1)'])
        ->assertHasFormErrors(['button_url']);
    Livewire::test(ListBanners::class)
        ->callAction(TestAction::make('create')->table(), [...$input, 'button_url' => '/products'])
        ->assertHasNoFormErrors();

    auth()->logout();
    $this->get(route('splash'))->assertOk()->assertSee('عرض العام');
    Banner::query()->update(['ends_at' => now()->subHour()]);
    $this->get(route('splash'))->assertDontSee('عرض العام');
});

it('adds a partner, an initiative and an industrial zone', function (): void {
    $supplier = User::factory()->supplier()->create();

    Livewire::actingAs($this->admin)->test(ListPartnerships::class)
        ->callAction(TestAction::make('create')->table(), ['user_id' => $supplier->id, 'starts_on' => now()->toDateString(), 'priority' => 3, 'is_active' => true])
        ->assertHasNoFormErrors();
    Livewire::test(ListInitiatives::class)
        ->callAction(TestAction::make('create')->table(), ['title_ar' => 'كسوة الشتاء', 'summary_ar' => 'توزيع ملابس', 'sort' => 0, 'is_published' => true])
        ->assertHasNoFormErrors();
    Livewire::test(ListIndustrialZones::class)
        ->callAction(TestAction::make('create')->table(), ['name_ar' => 'منطقة جديدة', 'name_en' => 'New Zone', 'governorate_id' => Governorate::query()->value('id'), 'sort' => 0, 'is_active' => true])
        ->assertHasNoFormErrors();

    expect(Partnership::query()->sole()->user_id)->toBe($supplier->id)
        ->and(IndustrialZone::query()->where('slug', 'new-zone')->exists())->toBeTrue();

    $initiative = Initiative::query()->sole();
    $this->get(route('initiatives.index'))->assertOk()->assertSee('كسوة الشتاء');
    $this->get(route('initiatives.show', $initiative))->assertOk();
    $initiative->update(['is_published' => false]);
    $this->get(route('initiatives.show', $initiative))->assertNotFound();
});

it('creates a free plan that each supplier can start once', function (): void {
    Livewire::actingAs($this->admin)->test(ListPlans::class)
        ->callAction(TestAction::make('create')->table(), [
            'name_ar' => 'الخطة المجانية', 'name_en' => 'Free starter', 'price_egp' => 0, 'days' => 14, 'trial_days' => 0, 'sort' => 0, 'is_active' => true,
        ])->assertHasNoFormErrors();
    $plan = Plan::query()->where('slug', 'free-starter')->sole();
    $supplier = User::factory()->supplier()->create();
    $supplier->subscriptions()->delete();

    auth()->logout();
    $this->get(route('splash'))->assertSee('الخطة المجانية');
    $this->actingAs($supplier)->get(route('supplier.subscription'))->assertOk()->assertSee(__('common.free'));
    $this->get(route('supplier.subscription.checkout', $plan))->assertOk()->assertSee(__('subscription.start_free'));
    $this->post(route('supplier.subscription.subscribe', $plan))->assertRedirect(route('supplier.subscription'));
    expect($supplier->hasActiveSubscription())->toBeTrue();

    $this->post(route('supplier.subscription.subscribe', $plan))->assertSessionHasErrors('plan');
    expect($supplier->subscriptions()->count())->toBe(1);

    Livewire::actingAs($this->admin)->test(ListPlans::class)->assertActionHidden(TestAction::make('delete')->table($plan));
});

it('lets an admin give a supplier a plan and cancel it', function (): void {
    $supplier = User::factory()->supplier()->create();
    $supplier->subscriptions()->delete();

    Livewire::actingAs($this->admin)->test(ListSubscriptions::class)
        ->callAction(TestAction::make('grantPlan')->table(), ['supplier_id' => $supplier->id, 'plan_id' => Plan::query()->value('id')])
        ->assertHasNoFormErrors();
    $subscription = $supplier->subscriptions()->sole();
    expect($supplier->hasActiveSubscription())->toBeTrue()->and((float) $subscription->amount_egp)->toBe(0.0);

    Livewire::test(ListSubscriptions::class)->callAction(TestAction::make('cancel')->table($subscription));
    expect($subscription->fresh()->status)->toBe(SubscriptionStatus::Cancelled)->and($supplier->hasActiveSubscription())->toBeFalse();
});

it('hides and restores a product', function (): void {
    $product = Product::factory()->create();
    $toggle = fn () => Livewire::actingAs($this->admin)->test(ListProducts::class)->callAction(TestAction::make('toggleVisibility')->table($product));

    $toggle();
    expect($product->isPubliclyVisible())->toBeFalse();
    $toggle();
    expect($product->isPubliclyVisible())->toBeTrue();
});

it('approves a catalogue from the supplier page', function (): void {
    Storage::fake(config('filesystems.documents_disk'));
    $profile = User::factory()->supplier()->create()->supplierProfile;
    $profile->addMedia(UploadedFile::fake()->create('c.pdf', 50, 'application/pdf'))->toMediaCollection('catalog');

    Livewire::actingAs($this->admin)->test(ViewSupplierProfile::class, ['record' => $profile->getRouteKey()])->callAction('toggleCatalog');

    expect($profile->fresh()->hasPublicCatalog())->toBeTrue();
});

it('separates visits from unique visitors by day and month', function (): void {
    $visitor = (string) Str::uuid();
    $recorder = app(VisitRecorder::class);
    $this->travelTo('2026-12-10 10:00:00');
    $recorder->record($visitor);
    $recorder->record($visitor);
    $this->travel(2)->hours();
    $recorder->record($visitor);
    $recorder->record((string) Str::uuid());

    expect($recorder->report('day', 5)->sole())->toBe(['period' => '2026-12-10', 'visits' => 3, 'visitors' => 2, 'page_views' => 4])
        ->and($recorder->report('month', 2)->sole()['period'])->toBe('2026-12');

    Livewire::actingAs($this->admin)->test(VisitReport::class)->assertSee('2026-12-10')->callAction('month')->assertSee('2026-12');
});

it('records a visit once per session of browsing', function (): void {
    $this->get(route('splash'))->assertOk();

    expect(SiteVisit::query()->count())->toBe(1);
});

it('logs what admins do, without secrets', function (): void {
    $plan = Plan::query()->firstOrFail();
    $this->actingAs($this->admin);
    $plan->update(['days' => 45]);
    $this->admin->update(['password' => 'a-new-Secret-9']);

    $entry = ActivityLog::query()->where('subject_type', 'Plan')->sole();
    expect($entry->changes['days'][1])->toBe(45)
        ->and(ActivityLog::query()->where('subject_type', 'User')->sole()->changes['password'])->toBe(['•••', '•••']);

    Livewire::test(ListActivityLogs::class)->assertCanSeeTableRecords([$entry])->mountAction(TestAction::make('view')->table($entry))->assertOk();

    $this->actingAs(User::factory()->buyer()->create());
    $plan->update(['days' => 50]);
    expect(ActivityLog::query()->where('subject_type', 'Plan')->count())->toBe(1);
});

it('lets an admin change their password only with the current one', function (): void {
    Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]);
    $this->admin->update(['password' => 'Old-secret-1']);
    $form = ['password' => 'violet-harbor-trumpet', 'passwordConfirmation' => 'violet-harbor-trumpet', 'email_notifications' => ['admin_rfq']];

    Livewire::actingAs($this->admin)->test(EditProfile::class)
        ->fillForm([...$form, 'currentPassword' => 'wrong'])->call('save')->assertHasFormErrors(['currentPassword'])
        ->fillForm([...$form, 'currentPassword' => 'Old-secret-1'])->call('save')->assertHasNoFormErrors();

    expect(Hash::check('violet-harbor-trumpet', $this->admin->fresh()->password))->toBeTrue()
        ->and($this->admin->fresh()->muted_email_notifications)->toContain('admin_tender')->not->toContain('admin_rfq');
});

it('asks for the second step when an admin turned it on', function (): void {
    $this->admin->update(['password' => 'Old-secret-1']);
    $this->admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP');
    expect($this->admin->getRawOriginal('app_authentication_secret'))->not->toContain('JBSWY3DP');

    Livewire::test(Login::class)
        ->fillForm(['email' => $this->admin->email, 'password' => 'Old-secret-1'])
        ->call('authenticate');

    $this->assertGuest();
});
