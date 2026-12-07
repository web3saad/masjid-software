<?php

use App\Modules\Admin\Livewire\AuditLogs;
use App\Modules\Admin\Livewire\LoginHistory;
use App\Modules\Admin\Livewire\Settings;
use App\Modules\Admin\Livewire\Users\Form as UserForm;
use App\Modules\Admin\Livewire\Users\Index as UserIndex;
use App\Modules\Admin\Livewire\Users\Show as UserShow;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active', 'password.changed', 'role:jamaat_admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::middleware('can:users.manage')->group(function () {
            Route::livewire('/users', UserIndex::class)->name('users.index');
            Route::livewire('/users/create', UserForm::class)->name('users.create');
            Route::livewire('/users/{user}/edit', UserForm::class)->name('users.edit');
            Route::livewire('/users/{user}', UserShow::class)->name('users.show');
        });

        Route::livewire('/settings', Settings::class)->middleware('can:settings.manage')->name('settings');
        Route::livewire('/audit-logs', AuditLogs::class)->middleware('can:audit.view')->name('audit-logs');
        Route::livewire('/login-history', LoginHistory::class)->middleware('can:audit.view')->name('login-history');
    });
