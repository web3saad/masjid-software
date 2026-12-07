<?php

namespace App\Modules\Platform\Http;

use Illuminate\Http\Request;

/** The masjid's own view of its plan, renewal date and payments — reachable even when expired. */
class SubscriptionController
{
    public function __invoke(Request $request)
    {
        $masjid = $request->user()->masjid()->withoutGlobalScopes()->firstOrFail();

        return view('platform.subscription', [
            'masjid' => $masjid->load('plan'),
            'payments' => $masjid->payments()->limit(24)->get(),
            'access' => $masjid->access(),
            'isAdmin' => $request->user()->isAdmin(),
        ]);
    }
}
