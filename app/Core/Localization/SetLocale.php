<?php

namespace App\Core\Localization;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the user's language (account preference → session choice → default).
 * Registered in the "web" group, so Livewire update requests use it too.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = Locales::resolve(
            $request->user()?->locale,
            $request->hasSession() ? $request->session()->get('locale') : null,
        );

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
