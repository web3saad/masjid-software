<?php

use App\Modules\Platform\Http\SubscriptionController;
use App\Modules\Platform\Http\SubscriptionPaymentController;
use App\Modules\Platform\Livewire\Dashboard;
use App\Modules\Platform\Livewire\Masjids\Index as MasjidIndex;
use App\Modules\Platform\Livewire\Masjids\Show as MasjidShow;
use App\Modules\Platform\Livewire\Plans;
use App\Modules\Platform\Livewire\Register;
use Illuminate\Support\Facades\Route;

// Public sign-up for new masjids.
Route::middleware(['web', 'guest'])->group(function () {
    Route::livewire('/register', Register::class)->name('register');
});

// A masjid's own plan and renewal page (open even when the subscription has lapsed).
Route::middleware(['web', 'auth', 'active', 'password.changed'])->group(function () {
    Route::get('/subscription', SubscriptionController::class)->name('subscription');
    Route::post('/subscription/order', [SubscriptionPaymentController::class, 'order'])->middleware('throttle:10,1')->name('subscription.order');
    Route::post('/subscription/verify', [SubscriptionPaymentController::class, 'verify'])->middleware('throttle:20,1')->name('subscription.verify');
});

// Razorpay calls this itself (no session, no CSRF token; the signature is checked instead).
Route::post('/razorpay/webhook', [SubscriptionPaymentController::class, 'webhook'])->middleware('web')->name('razorpay.webhook');

// The platform console: only for the people who run the service.
Route::middleware(['web', 'auth', 'active', 'password.changed', 'platform'])
    ->prefix('platform')
    ->name('platform.')
    ->group(function () {
        Route::livewire('/', Dashboard::class)->name('dashboard');
        Route::livewire('/masjids', MasjidIndex::class)->name('masjids.index');
        Route::livewire('/masjids/{masjid}', MasjidShow::class)->name('masjids.show');
        Route::livewire('/plans', Plans::class)->name('plans');
    });
