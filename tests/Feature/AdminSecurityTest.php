<?php

use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\Auth\Login;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\SupplierDocument;
use App\Models\User;
use App\Rules\StrongAdminPassword;
use App\Services\AdminLoginThrottle;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;

beforeEach(function (): void {
    Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]);
});

it('sends an admin without two-factor sign-in to set it up, inside and outside the panel', function (): void {
    $setUp = filament()->getPanel('admin')->getSetUpRequiredMultiFactorAuthenticationUrl();
    $document = SupplierDocument::factory()->for(User::factory()->supplier()->create()->supplierProfile)->create();

    $this->actingAs(User::factory()->admin()->withoutTwoFactor()->create());

    $this->get('/admin')->assertRedirect($setUp);
    $this->get('/admin/users')->assertRedirect($setUp);
    $this->get(route('supplier-documents.show', $document))->assertRedirect($setUp);
    $this->get($setUp)->assertOk();
    $this->post(route('logout'))->assertRedirect(route('splash'));
});

it('rejects weak admin passwords', function (string $password): void {
    $validator = Validator::make(['password' => $password], ['password' => StrongAdminPassword::rules('mona.farouk@nile.test', 'Mona Farouk')]);

    expect($validator->fails())->toBeTrue();
})->with([
    'too short' => 'violet-harbor1',
    'repeated word' => 'passwordpassword',
    'common words' => 'Welcome-Password-2026',
    'number run' => '123456789012345',
    'one character' => 'aaaaaaaaaaaaaaaa',
    'repeated group' => 'xk9xk9xk9xk9xk9xk9',
    'own name' => 'MonaFarouk-farouk-99',
    'over the bcrypt limit' => str_repeat('violet harbor ', 6),
]);

it('accepts long passphrases', function (string $password): void {
    $validator = Validator::make(['password' => $password], ['password' => StrongAdminPassword::rules('mona@nile.test', 'Mona Farouk')]);

    expect($validator->passes())->toBeTrue();
})->with([
    'fifteen characters' => 'violet-harbor-1',
    'words with spaces' => 'violet harbor trumpet canyon',
    'seventy-two characters' => str_pad('violet harbor trumpet canyon ', 72, 'gravel lantern orbit pickle '),
    'arabic' => 'قهوة نافذة سحابة جبل',
]);

it('rejects an admin password found in a data leak', function (): void {
    $hash = strtoupper(sha1('violet harbor trumpet'));
    Http::swap(new Factory);
    Http::fake(['api.pwnedpasswords.com/*' => Http::response(substr($hash, 5).':12')]);

    $admin = User::factory()->admin()->create(['password' => 'password']);

    Livewire::actingAs($admin)->test(EditProfile::class)
        ->fillForm(['password' => 'violet harbor trumpet', 'passwordConfirmation' => 'violet harbor trumpet', 'currentPassword' => 'password'])
        ->call('save')
        ->assertHasFormErrors(['password']);
});

it('holds new admin accounts, but not other accounts, to the admin password rules', function (): void {
    $account = ['name' => 'Mona Farouk', 'email' => 'mona@nile.test', 'phone' => '01012345678', 'password' => 'short-one-9'];

    Livewire::actingAs(User::factory()->admin()->create())->test(CreateUser::class)
        ->fillForm(['role' => 'admin'])
        ->fillForm([...$account, 'is_super_admin' => true])
        ->call('create')
        ->assertHasFormErrors(['password'])
        ->fillForm(['role' => 'buyer'])
        ->fillForm($account)
        ->call('create')
        ->assertHasNoFormErrors(['password']);
});

it('locks an admin account after repeated wrong passwords from any address', function (): void {
    $admin = User::factory()->admin()->create(['email' => 'boss@nile.test', 'password' => 'password']);

    foreach (range(1, AdminLoginThrottle::MAX_FAILURES) as $attempt) {
        $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$attempt}"])
            ->post(route('login'), ['login' => 'boss@nile.test', 'password' => 'wrong'])
            ->assertSessionHasErrors('login');
    }

    $signIn = fn () => Livewire::test(Login::class)
        ->fillForm(['email' => 'Boss@nile.test', 'password' => 'password'])
        ->call('authenticate');

    $signIn()->assertSet('userUndertakingMultiFactorAuthentication', null)->assertNotified();
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
        ->post(route('login'), ['login' => 'boss@nile.test', 'password' => 'password'])
        ->assertSessionHasErrors(['login' => __('auth.failed')]);

    $this->travel(AdminLoginThrottle::LOCK_SECONDS + 1)->seconds();
    expect($signIn()->get('userUndertakingMultiFactorAuthentication'))->not->toBeNull();
    $this->assertGuest();
});

it('counts wrong two-factor codes towards the lock and never signs in with one', function (): void {
    $admin = User::factory()->admin()->create(['password' => 'password']);
    $code = AppAuthentication::make()->getCurrentCode($admin);

    Livewire::test(Login::class)
        ->fillForm(['email' => $admin->email, 'password' => 'password'])
        ->call('authenticate')
        ->set('data.multiFactor.app.code', str_pad((string) (((int) $code + 500_000) % 1_000_000), 6, '0', STR_PAD_LEFT))
        ->call('authenticate');

    $this->assertGuest();
    expect(RateLimiter::attempts('admin-login:'.sha1($admin->email)))->toBe(1);
});

it('refuses a two-factor code that was already used', function (): void {
    $this->freezeTime();
    $admin = User::factory()->admin()->create(['password' => 'password']);
    $code = AppAuthentication::make()->getCurrentCode($admin);
    $signIn = fn () => Livewire::test(Login::class)
        ->fillForm(['email' => $admin->email, 'password' => 'password'])
        ->call('authenticate')
        ->set('data.multiFactor.app.code', $code)
        ->call('authenticate');

    $signIn();
    $this->assertAuthenticatedAs($admin);
    auth()->logout();

    $signIn();
    $this->assertGuest();
});

it('does not lock a buyer who shares the email of a locked admin', function (): void {
    $buyer = User::factory()->buyer()->create(['email' => 'shared@nile.test', 'password' => 'buyer-secret-1']);
    User::factory()->admin()->create(['email' => 'shared@nile.test', 'password' => 'password']);
    foreach (range(1, AdminLoginThrottle::MAX_FAILURES) as $attempt) {
        app(AdminLoginThrottle::class)->recordFailure('shared@nile.test');
    }

    $this->post(route('login'), ['login' => 'shared@nile.test', 'password' => 'buyer-secret-1']);

    $this->assertAuthenticatedAs($buyer);
});
