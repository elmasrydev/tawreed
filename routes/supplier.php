<?php

use App\Http\Controllers\Supplier\AccountController;
use App\Http\Controllers\Supplier\CatalogController;
use App\Http\Controllers\Supplier\ChatController;
use App\Http\Controllers\Supplier\CompanyProfileController;
use App\Http\Controllers\Supplier\CoverageController;
use App\Http\Controllers\Supplier\DashboardController;
use App\Http\Controllers\Supplier\DocumentController;
use App\Http\Controllers\Supplier\FeedController;
use App\Http\Controllers\Supplier\PortfolioController;
use App\Http\Controllers\Supplier\ProductController;
use App\Http\Controllers\Supplier\QuoteController;
use App\Http\Controllers\Supplier\SampleRequestController;
use App\Http\Controllers\Supplier\SubscriptionController;
use App\Http\Controllers\Supplier\TenderApplicationController;
use Illuminate\Support\Facades\Route;

/*
 * Supplier area. Every route here assumes an authenticated, active supplier.
 */

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('rfqs', [FeedController::class, 'index'])->name('feed');
Route::get('rfqs/{rfq}', [FeedController::class, 'show'])->name('rfqs.show');
Route::get('rfqs/{rfq}/attachments/{media}', [FeedController::class, 'attachment'])->name('rfqs.attachment');
Route::livewire('rfqs/{rfq}/quote', 'supplier.submit-quote')->name('rfqs.quote');

Route::get('quotes', [QuoteController::class, 'index'])->name('quotes.index');
Route::get('account', AccountController::class)->name('account');
Route::put('account/company', [CompanyProfileController::class, 'update'])->name('company.update');
Route::put('account/coverage', [CoverageController::class, 'update'])->name('coverage.update');
Route::post('account/documents', [DocumentController::class, 'store'])->name('documents.store');
Route::post('account/portfolio', [PortfolioController::class, 'store'])->name('portfolio.store');
Route::put('account/portfolio/{portfolioItem}', [PortfolioController::class, 'update'])->name('portfolio.update');
Route::delete('account/portfolio/{portfolioItem}', [PortfolioController::class, 'destroy'])->name('portfolio.destroy');

Route::post('account/catalog', [CatalogController::class, 'store'])->name('catalog.store');
Route::get('account/catalog', [CatalogController::class, 'show'])->name('catalog.show');
Route::delete('account/catalog', [CatalogController::class, 'destroy'])->name('catalog.destroy');

Route::resource('products', ProductController::class)->except('show');
Route::patch('quotes/{quote}/sample', SampleRequestController::class)->name('quotes.sample');

Route::get('tenders', [TenderApplicationController::class, 'index'])->name('tenders.index');
Route::get('tenders/{tender}/apply', [TenderApplicationController::class, 'create'])->name('tenders.apply');
Route::post('tenders/{tender}/apply', [TenderApplicationController::class, 'store'])->name('tenders.store');

Route::get('subscription', [SubscriptionController::class, 'show'])->name('subscription');
Route::get('subscription/plans/{plan}/checkout', [SubscriptionController::class, 'checkout'])->name('subscription.checkout');
Route::post('subscription/plans/{plan}', [SubscriptionController::class, 'store'])->name('subscription.subscribe');
Route::get('subscription/payment/return', [SubscriptionController::class, 'paymentReturn'])->name('subscription.payment-return');
Route::patch('subscription/auto-renew', [SubscriptionController::class, 'toggleAutoRenew'])->name('subscription.auto-renew');
Route::get('invoices/{invoice}', [SubscriptionController::class, 'invoice'])->name('invoices.show');

Route::middleware('subscribed')->group(function (): void {
    Route::get('chats', [ChatController::class, 'index'])->name('chats.index');
    Route::get('chats/{conversation}', [ChatController::class, 'show'])
        ->middleware('can:view,conversation')
        ->name('chats.show');
});
