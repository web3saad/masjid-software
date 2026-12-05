<?php

namespace App\Core\Localization;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Printable documents may be produced in any language (?locale=kn) regardless
 * of the user's interface language, e.g. a Malayalam receipt from an English UI.
 */
class DocumentLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $requested = $request->query('locale');

        if (is_string($requested) && Locales::isSupported($requested)) {
            app()->setLocale($requested);
        }

        return $next($request);
    }
}
