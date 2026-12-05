<?php

use App\Modules\Madrasa\Livewire\Dashboard as MadrasaDashboard;
use App\Modules\Madrasa\Teaching\Livewire\Dashboard as TeacherDashboard;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active', 'password.changed'])
    ->prefix('madrasa')
    ->name('madrasa.')
    ->group(function () {
        // Admin-only overview of the whole Madrasa.
        Route::livewire('/', MadrasaDashboard::class)
            ->middleware(['role:jamaat_admin', 'can:madrasa.dashboard'])
            ->name('dashboard');

        // Teacher workspace. Records shown here are scoped to the teacher's assignments.
        Route::livewire('/my', TeacherDashboard::class)
            ->middleware(['role:jamaat_admin|teacher', 'can:madrasa.teach'])
            ->name('my.dashboard');
    });
