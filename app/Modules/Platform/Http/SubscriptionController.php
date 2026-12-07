<?php

namespace App\Modules\Platform\Http;

use App\Modules\Platform\Enums\Access;
use App\Modules\Platform\Services\RazorpayGateway;
use Illuminate\Http\Request;

/** The masjid's own view of its plan, renewal date and payments — reachable even when expired. */
class SubscriptionController
{
    public function __invoke(Request $request, RazorpayGateway $gateway)
    {
        $masjid = $request->user()->masjid()->withoutGlobalScopes()->firstOrFail();
        $isAdmin = $request->user()->isAdmin();

        // Billing is the administrator's business. Others only land here when access is paused,
        // to be told to contact their administrator.
        abort_unless($isAdmin || $masjid->access() === Access::Blocked, 403);

        return view('platform.subscription', [
            'masjid' => $masjid->load('plan'),
            'payments' => $masjid->payments()->limit(24)->get(),
            'access' => $masjid->access(),
            'isAdmin' => $isAdmin,
            'payOnline' => $isAdmin && $gateway->enabled() && (float) $masjid->plan?->price_monthly > 0,
            'months' => config('platform.billing_months'),
        ]);
    }
}
