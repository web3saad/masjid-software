<?php

use App\Modules\Events\Livewire\Announcements;
use App\Modules\Events\Livewire\Events;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active', 'password.changed', 'role:jamaat_admin', 'can:events.manage'])
    ->prefix('jamaat')
    ->name('jamaat.')
    ->group(function () {
        Route::livewire('/events', Events::class)->name('events.index');
        Route::livewire('/announcements', Announcements::class)->name('announcements.index');
    });
