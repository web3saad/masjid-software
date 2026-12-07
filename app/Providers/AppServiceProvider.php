<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Every request from a signed-in user counts toward one per-user limit (guests are
        // limited on sign-in and sign-up instead). Generous enough for fast data entry.
        RateLimiter::for('signed-in', fn (Request $request) => $request->user()
            ? Limit::perMinute((int) config('app.user_requests_per_minute', 300))->by('user:'.$request->user()->getAuthIdentifier())
            : Limit::none());
    }
}
