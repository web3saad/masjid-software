<?php

namespace App\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limits "send me a reset link": 3 per address and 10 per visitor an hour. Over the limit the
 * visitor gets the normal "check your email" answer, so it reveals nothing and mails nobody.
 */
class ThrottlePasswordReset
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('POST') || ! $request->routeIs('password.email')) {
            return $next($request);
        }

        $limits = [
            'reset-email|'.Str::lower(trim((string) $request->input('email'))) => 3,
            'reset-ip|'.$request->ip() => 10,
        ];

        $blocked = false;

        foreach ($limits as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $blocked = true;
            } else {
                RateLimiter::hit($key, 3600);
            }
        }

        return $blocked ? back()->with('status', __('auth.forgot.sent')) : $next($request);
    }
}
