<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\ResetPassword;
use App\Actions\Auth\SendPasswordResetLinks;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PasswordResetNotification;
use App\Rules\DiffersFromLinkedAccountPasswords;
use App\Rules\StrongAdminPassword;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * The answer is the same, and as quick, whether or not the account exists,
     * so the form does not reveal who is registered.
     */
    public function store(Request $request): RedirectResponse
    {
        $login = $request->validate(['login' => ['required', 'string', 'max:180']])['login'];

        defer(fn () => app(SendPasswordResetLinks::class)->handle($login));

        return back()->with('status', __('auth_ui.reset_link_sent'));
    }

    public function edit(Request $request, User $user): View|RedirectResponse
    {
        if (! $this->linkIsValid($request, $user)) {
            return $this->rejectLink();
        }

        return view('auth.reset-password', ['user' => $user, 'action' => $request->getRequestUri()]);
    }

    public function update(Request $request, User $user, ResetPassword $resetPassword): RedirectResponse
    {
        if (! $this->linkIsValid($request, $user)) {
            return $this->rejectLink();
        }

        $validated = $request->validate([
            'password' => [
                'required', 'string', 'confirmed',
                ...($user->isAdmin() ? StrongAdminPassword::rules($user->email, $user->name) : [Password::defaults()]),
                new DiffersFromLinkedAccountPasswords($user->email, $user->phone, $user->id),
            ],
        ]);

        $resetPassword->handle($user, $validated['password']);

        Auth::logout();
        $request->session()->regenerate(destroy: true);

        if ($user->isAdmin()) {
            Notification::make()->success()->title(__('auth_ui.reset_done'))->send();

            return redirect()->route('filament.admin.auth.login');
        }

        return redirect()->route('login')->with('status', __('auth_ui.reset_done'));
    }

    private function linkIsValid(Request $request, User $user): bool
    {
        return $request->hasValidRelativeSignature()
            && ! $user->isSuspended()
            && hash_equals(PasswordResetNotification::fingerprint($user), $request->string('token')->toString());
    }

    private function rejectLink(): RedirectResponse
    {
        return redirect()->route('password.request')->withErrors(['login' => __('auth_ui.reset_link_invalid')]);
    }
}
