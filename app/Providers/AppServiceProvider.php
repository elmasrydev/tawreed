<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Contracts\SmsSender;
use App\Models\AdminRole;
use App\Models\Banner;
use App\Models\Category;
use App\Models\IndustrialZone;
use App\Models\Initiative;
use App\Models\Partnership;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Report;
use App\Models\Rfq;
use App\Models\Subscription;
use App\Models\SupplierDocument;
use App\Models\SupplierProfile;
use App\Models\Tender;
use App\Models\TenderApplication;
use App\Models\Testimonial;
use App\Models\User;
use App\Observers\AdminActivityObserver;
use App\Services\Payment\FakePaymentGateway;
use App\Services\Payment\PaymobGateway;
use App\Services\Sms\LogSmsSender;
use Filament\Auth\MultiFactor\Http\Middleware\EnsureMultiFactorAuthenticationIsEnabled;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\NotPwnedVerifier;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Models whose changes by admins are kept in the activity log.
     *
     * @var list<class-string<Model>>
     */
    private const AUDITED_MODELS = [
        AdminRole::class, Banner::class, Category::class, IndustrialZone::class, Initiative::class, Partnership::class,
        Plan::class, Product::class, Quote::class, Report::class, Rfq::class, Subscription::class,
        SupplierDocument::class, SupplierProfile::class, Tender::class, TenderApplication::class,
        Testimonial::class, User::class,
    ];

    private const LEAK_CHECK_TIMEOUT_SECONDS = 5;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsSender::class, LogSmsSender::class);

        // An outage of the leaked-password service must not hang the form.
        $this->app->extend(UncompromisedVerifier::class, fn (): UncompromisedVerifier => new NotPwnedVerifier(
            $this->app->make(HttpFactory::class),
            self::LEAK_CHECK_TIMEOUT_SECONDS,
        ));

        $this->app->bind(PaymentGateway::class, function (): PaymentGateway {
            $paymob = config('services.paymob');

            if (FakePaymentGateway::isAllowed() && (blank($paymob['secret_key']) || $this->app->runningUnitTests())) {
                return new FakePaymentGateway;
            }

            return new PaymobGateway(
                baseUrl: $paymob['base_url'],
                secretKey: (string) $paymob['secret_key'],
                publicKey: (string) $paymob['public_key'],
                hmacSecret: (string) $paymob['hmac_secret'],
                integrationIds: $paymob['integration_ids'],
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (self::AUDITED_MODELS as $model) {
            $model::observe(AdminActivityObserver::class);
        }

        // Keeps the two-factor check on every action of an open admin page,
        // not only when the page loads.
        Livewire::addPersistentMiddleware([EnsureMultiFactorAuthenticationIsEnabled::class]);
    }
}
