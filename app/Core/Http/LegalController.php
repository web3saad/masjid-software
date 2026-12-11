<?php

namespace App\Core\Http;

use App\Modules\Platform\Models\Plan;
use Illuminate\Contracts\View\View;

/**
 * /terms and /privacy. The numbers they quote (price, trial, grace and retention days)
 * come from the live settings, so the pages never disagree with what the software does.
 */
class LegalController
{
    public function terms(): View
    {
        return view('legal.terms', $this->facts());
    }

    public function privacy(): View
    {
        return view('legal.privacy', $this->facts());
    }

    public function refund(): View
    {
        return view('legal.refund', $this->facts());
    }

    public function contact(): View
    {
        return view('legal.contact', $this->facts());
    }

    /** @return array<string, mixed> */
    private function facts(): array
    {
        $plan = Plan::query()->active()->orderBy('sort_order')->first();
        $months = config('platform.billing_months');

        return [
            'brand' => config('landing.name'),
            'operator' => config('legal.operator'),
            'officer' => config('legal.grievance_officer'),
            'email' => config('legal.email'),
            'whatsapp' => preg_replace('/\D+/', '', (string) config('legal.whatsapp')),
            'jurisdiction' => config('legal.jurisdiction'),
            'address' => config('legal.address'),
            'price' => $plan ? money($plan->price_monthly) : null,
            'trialDays' => (int) config('platform.trial_days'),
            'graceDays' => (int) config('platform.grace_days'),
            'retentionDays' => (int) config('platform.data_retention_days'),
            'billingMonths' => implode(', ', array_slice($months, 0, -1)).' or '.last($months),
        ];
    }
}
