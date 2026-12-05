<?php

namespace App\Core\Http;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * "/" — sends each user to the dashboard for their role.
 */
class HomeController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $route = $user->homeRouteName();

        if ($route === null) {
            // An account without a role cannot use the system.
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', __('auth.no_role'));
        }

        return redirect()->route($route);
    }
}
