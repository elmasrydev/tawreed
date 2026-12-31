<?php

use App\Actions\Auth\ResetPassword;
use App\Models\User;
use App\Notifications\PasswordResetNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    seedReferenceData();
    Notification::fake();

    $this->buyer = User::factory()->buyer()->create(['email' => 'owner@nile.test', 'phone' => '01012345678', 'password' => 'Old-secret-1']);
});

it('emails a link that changes the password once', function (): void {
    $this->get(route('password.request'))->assertOk();
    $this->post(route('password.email'), ['login' => 'owner@nile.test'])->assertSessionHas('status', __('auth_ui.reset_link_sent'));

    $url = null;
    Notification::assertSentTo($this->buyer, function (PasswordResetNotification $sent) use (&$url): bool {
        $mail = $sent->toMail($this->buyer);
        $url = $mail->actionUrl;

        return str_contains((string) $mail->render(), 'reset-password');
    });

    $this->get($url)->assertOk()->assertSee('owner@nile.test');
    $this->post($url, ['password' => 'New-secret-22', 'password_confirmation' => 'New-secret-22'])->assertRedirect(route('login'));
    expect(Hash::check('New-secret-22', $this->buyer->fresh()->password))->toBeTrue();
    $this->assertGuest();

    $this->get($url)->assertRedirect(route('password.request'));
    $this->post($url, ['password' => 'Third-secret-3', 'password_confirmation' => 'Third-secret-3'])->assertSessionHasErrors('login');
    $this->post(route('login'), ['login' => 'owner@nile.test', 'password' => 'New-secret-22']);
    $this->assertAuthenticatedAs($this->buyer);
});

it('sends a separate link for each account that shares the contact', function (): void {
    $supplier = User::factory()->supplier()->create(['email' => 'owner@nile.test', 'phone' => '01012345678', 'password' => 'Supplier-secret-1']);

    $this->post(route('password.email'), ['login' => '010 1234 5678']);
    Notification::assertSentTo([$this->buyer, $supplier], PasswordResetNotification::class);

    $url = PasswordResetNotification::url($supplier);
    $this->post($url, ['password' => 'Old-secret-1', 'password_confirmation' => 'Old-secret-1'])->assertSessionHasErrors('password');
    $this->post($url, ['password' => 'New-secret-22', 'password_confirmation' => 'New-secret-22'])->assertSessionHasNoErrors();

    expect(Hash::check('New-secret-22', $supplier->fresh()->password))->toBeTrue()
        ->and(Hash::check('Old-secret-1', $this->buyer->fresh()->password))->toBeTrue();
});

it('gives the same answer for an unknown account', function (): void {
    $this->post(route('password.email'), ['login' => 'nobody@nile.test'])->assertSessionHas('status', __('auth_ui.reset_link_sent'));

    Notification::assertNothingSent();
});

it('does not flood an inbox', function (): void {
    $this->post(route('password.email'), ['login' => 'owner@nile.test']);
    $this->post(route('password.email'), ['login' => 'owner@nile.test']);

    Notification::assertSentToTimes($this->buyer, PasswordResetNotification::class, 1);
});

it('refuses expired, altered and suspended links', function (): void {
    $url = PasswordResetNotification::url($this->buyer);
    $other = User::factory()->supplier()->create();

    $this->get(str_replace("reset-password/{$this->buyer->id}", "reset-password/{$other->id}", $url))->assertRedirect(route('password.request'));
    $this->travel(61)->minutes();
    $this->get($url)->assertRedirect(route('password.request'));

    $this->buyer->update(['status' => 'suspended']);
    $this->get(PasswordResetNotification::url($this->buyer))->assertRedirect(route('password.request'));
});

it('sends an admin back to the panel, where the second step still applies', function (): void {
    $admin = User::factory()->admin()->create(['email' => 'boss@nile.test']);
    Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]);

    $this->get(route('filament.admin.auth.login'))->assertOk()->assertSee(route('password.request'), false);
    $this->post(PasswordResetNotification::url($admin), ['password' => 'New-secret-22', 'password_confirmation' => 'New-secret-22'])
        ->assertSessionHasErrors('password');
    $this->post(PasswordResetNotification::url($admin), ['password' => 'violet-harbor-trumpet', 'password_confirmation' => 'violet-harbor-trumpet'])
        ->assertRedirect(route('filament.admin.auth.login'));

    $this->post(route('login'), ['login' => 'boss@nile.test', 'password' => 'violet-harbor-trumpet'])
        ->assertSessionHasErrors(['login' => __('auth.admin_two_factor')]);
    $this->assertGuest();
});

it('signs the account out everywhere', function (): void {
    config(['session.driver' => 'database']);
    $other = User::factory()->buyer()->create();
    foreach (['mine' => $this->buyer->id, 'theirs' => $other->id] as $id => $userId) {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $userId, 'payload' => '', 'last_activity' => time()]);
    }

    app(ResetPassword::class)->handle($this->buyer, 'New-secret-22');

    expect(DB::table('sessions')->pluck('id')->all())->toBe(['theirs']);
});
