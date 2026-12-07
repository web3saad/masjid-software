<?php

use App\Modules\Account\Livewire\ForcePasswordChange;
use App\Modules\Account\Livewire\Notifications;
use App\Modules\Account\Livewire\Profile;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active'])->group(function () {
    // Reachable while a temporary password is still in use (no "password.changed" here).
    Route::livewire('/password/change', ForcePasswordChange::class)->name('password.change');

    Route::middleware('password.changed')->group(function () {
        Route::livewire('/profile', Profile::class)->name('profile');
        Route::livewire('/notifications', Notifications::class)->name('notifications');
    });
});
