<?php

use App\Modules\Welfare\Livewire\Form;
use App\Modules\Welfare\Livewire\Index;
use App\Modules\Welfare\Livewire\Show;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active', 'password.changed', 'role:jamaat_admin'])
    ->prefix('jamaat/welfare')
    ->name('jamaat.welfare.')
    ->group(function () {
        Route::livewire('/', Index::class)->middleware('can:welfare.view')->name('index');
        Route::livewire('/create', Form::class)->middleware('can:welfare.manage')->name('create');
        Route::livewire('/{welfare}/edit', Form::class)->middleware('can:welfare.manage')->name('edit');
        Route::livewire('/{welfare}', Show::class)->middleware('can:welfare.view')->name('show');
    });
