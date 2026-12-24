<?php

use App\Enums\UserRole;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredBuyerController;
use App\Http\Controllers\Auth\RegisteredSupplierController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\GovernorateController;
use App\Http\Controllers\InitiativeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PublicRfqController;
use App\Http\Controllers\SplashController;
use App\Http\Controllers\SupplierDocumentFileController;
use App\Http\Controllers\TenderApplicationFileController;
use App\Http\Controllers\TenderController;
use App\Http\Controllers\Webhooks\PaymobWebhookController;
use App\Http\Middleware\EnsureUserHasRole;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', SplashController::class)->name('splash');
Route::get('rfqs', PublicRfqController::class)->name('rfqs.index');
Route::get('categories', CategoryController::class)->name('categories.index');
Route::get('products', [ProductController::class, 'index'])->name('products.index');
Route::get('products/{product}', [ProductController::class, 'show'])->name('products.show');
Route::get('companies/{supplierProfile}', [CompanyController::class, 'show'])->name('companies.show');
Route::get('companies/{supplierProfile}/catalog', [CompanyController::class, 'catalog'])->name('companies.catalog');
Route::get('governorates', [GovernorateController::class, 'index'])->name('governorates.index');
Route::get('governorates/{governorate:slug}', [GovernorateController::class, 'show'])->name('governorates.show');
Route::get('partners/{partnership}', PartnerController::class)->whereNumber('partnership')->name('partners.show');
Route::get('tenders', [TenderController::class, 'index'])->name('tenders.index');
Route::get('tenders/{tender}', [TenderController::class, 'show'])->name('tenders.show');
Route::get('tenders/{tender}/booklet', [TenderController::class, 'booklet'])->name('tenders.booklet');
Route::get('initiatives', [InitiativeController::class, 'index'])->name('initiatives.index');
Route::get('initiatives/{initiative}', [InitiativeController::class, 'show'])->name('initiatives.show');
Route::post('contact', [ContactController::class, 'store'])
    ->middleware('throttle:5,10')
    ->name('contact.store');

Route::post('webhooks/paymob', PaymobWebhookController::class)->name('webhooks.paymob');

Route::patch('locale/{locale}', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware('guest')->group(function (): void {
    Route::view('register', 'auth.register')->name('register');

    Route::get('register/buyer', [RegisteredBuyerController::class, 'create'])->name('register.buyer');
    Route::post('register/buyer', [RegisteredBuyerController::class, 'store']);

    Route::get('register/supplier', [RegisteredSupplierController::class, 'create'])->name('register.supplier');
    Route::post('register/supplier', [RegisteredSupplierController::class, 'store']);

    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
});

// Open to signed-in visitors too: the link may be opened while another account is in use.
Route::get('reset-password/{user}', [PasswordResetController::class, 'edit'])->whereNumber('user')->name('password.reset');
Route::post('reset-password/{user}', [PasswordResetController::class, 'update'])->whereNumber('user')->middleware('throttle:10,1');

Route::middleware('auth')->group(function (): void {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('verify-email', [EmailVerificationController::class, 'show'])->name('email.verify');
    Route::post('verify-email', [EmailVerificationController::class, 'store']);
    Route::post('verify-email/resend', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:3,1')
        ->name('email.resend');

    Route::get('supplier-documents/{supplierDocument}', SupplierDocumentFileController::class)
        ->name('supplier-documents.show');
    Route::get('tender-applications/{tenderApplication}/documents/{media}', TenderApplicationFileController::class)
        ->whereNumber('media')
        ->name('tender-applications.document');
});

Route::middleware(['auth', 'verified', EnsureUserHasRole::for(UserRole::Buyer, UserRole::Supplier)])
    ->prefix('notifications')
    ->name('notifications.')
    ->group(function (): void {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('read-all', [NotificationController::class, 'readAll'])->name('read-all');
        Route::put('preferences', [NotificationController::class, 'updatePreferences'])->name('preferences');
        Route::get('{notification}/open', [NotificationController::class, 'open'])->name('open');
    });

Route::middleware(['auth', 'verified', 'role:'.UserRole::Buyer->value])
    ->prefix('buyer')
    ->name('buyer.')
    ->group(base_path('routes/buyer.php'));

Route::middleware(['auth', 'verified', 'role:'.UserRole::Supplier->value])
    ->prefix('supplier')
    ->name('supplier.')
    ->group(base_path('routes/supplier.php'));

/*
 * Local convenience for walking the app as a seeded demo account without
 * typing credentials. Never registered outside a local environment with the
 * flag explicitly on.
 */
if (app()->isLocal() && env('DEV_LOGIN_AS_ENABLED', false)) {
    Route::get('dev/login-as/{email}', function (string $email) {
        auth()->login(User::where('email', $email)->firstOrFail());

        return redirect()->route(auth()->user()->role->homeRoute());
    })->name('dev.login-as');
}
