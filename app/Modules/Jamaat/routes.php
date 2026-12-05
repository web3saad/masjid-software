<?php

use App\Modules\Jamaat\Livewire\Dashboard;
use Illuminate\Support\Facades\Route;

// Every /jamaat route requires the Jamaat Admin ROLE as well as its own permission.
Route::middleware(['web', 'auth', 'active', 'password.changed', 'role:jamaat_admin'])
    ->prefix('jamaat')
    ->name('jamaat.')
    ->group(function () {
        Route::livewire('/', Dashboard::class)->middleware('can:jamaat.dashboard')->name('dashboard');
    });
