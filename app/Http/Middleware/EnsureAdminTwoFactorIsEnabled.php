<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The panel makes admins set up two-factor sign-in before anything else. This
 * holds them to it outside the panel too, such as on links to private files.
 */
class EnsureAdminTwoFactorIsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->isAdmin() || $user->hasTwoFactorEnabled() || $this->isNeededForSetUp($request)) {
            return $next($request);
        }

        return redirect()->to(Filament::getPanel('admin')->getSetUpRequiredMultiFactorAuthenticationUrl());
    }

    /**
     * The set-up screen is a Livewire page; pages behind it cannot be reached
     * this way because the panel checks them itself.
     */
    private function isNeededForSetUp(Request $request): bool
    {
        return $request->routeIs('logout', 'locale.update', '*livewire.update');
    }
}
