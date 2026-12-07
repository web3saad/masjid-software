<?php

namespace App\Core\Tenancy;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the current masjid from the signed-in user, before route-model binding,
 * so every record a URL points at is looked up inside that masjid only.
 *
 * A masjid whose trial or subscription is over, or that is suspended, can only
 * reach the subscription page (and sign out) until it is renewed.
 */
class IdentifyMasjid
{
    /** Routes a blocked masjid can still use. */
    private const ALWAYS_OPEN = ['subscription', 'subscription.*', 'razorpay.webhook', 'logout', 'locale.update'];

    public function __construct(private readonly Tenancy $tenancy) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if ($user->masjid_id === null) {
            // The platform administrator works across all masjids.
            $this->tenancy->set(null);

            return $next($request);
        }

        $masjid = $user->masjid()->withoutGlobalScopes()->first();
        $this->tenancy->set($masjid);

        if ($masjid !== null && ! $masjid->access()->allowed() && ! $request->routeIs(...self::ALWAYS_OPEN)) {
            return $request->expectsJson() || $request->hasHeader('X-Livewire')
                ? abort(402)
                : redirect()->route('subscription');
        }

        return $next($request);
    }
}
