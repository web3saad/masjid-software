<?php

use App\Modules\Marriage\Http\MarriagePrintController;
use App\Modules\Marriage\Livewire\Form;
use App\Modules\Marriage\Livewire\Index;
use App\Modules\Marriage\Livewire\Show;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active', 'password.changed', 'role:jamaat_admin'])
    ->prefix('jamaat/marriages')
    ->name('jamaat.marriages.')
    ->group(function () {
        Route::livewire('/', Index::class)->middleware('can:marriage.view')->name('index');
        Route::livewire('/create', Form::class)->middleware('can:marriage.manage')->name('create');
        Route::livewire('/{marriage}/edit', Form::class)->middleware('can:marriage.manage')->name('edit');
        Route::livewire('/{marriage}', Show::class)->middleware('can:marriage.view')->name('show');
        Route::get('/{marriage}/pdf/{document}', MarriagePrintController::class)->middleware(['can:marriage.view', 'doc.locale'])->name('pdf');
    });
