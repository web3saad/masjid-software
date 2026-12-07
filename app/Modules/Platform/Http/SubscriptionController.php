<?php

namespace App\Modules\Platform\Http;

use App\Modules\Platform\Services\RazorpayGateway;
use Illuminate\Http\Request;

/** The masjid's own view of its plan, renewal date and payments — reachable even when expired. */
class SubscriptionController
{
    public function __invoke(Request $request, RazorpayGateway $gateway)
    {
        $masjid = $request->user()->masjid()->withoutGlobalScopes()->firstOrFail();
        $isAdmin = $request->user()->isAdmin();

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
