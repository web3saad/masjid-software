<?php

use App\Modules\Community\Livewire\Areas\Index as AreaIndex;
use App\Modules\Community\Livewire\Households\Form as HouseholdForm;
use App\Modules\Community\Livewire\Households\Index as HouseholdIndex;
use App\Modules\Community\Livewire\Households\Show as HouseholdShow;
use App\Modules\Community\Livewire\Residents\Form as ResidentForm;
use App\Modules\Community\Livewire\Residents\Index as ResidentIndex;
use App\Modules\Community\Livewire\Residents\Show as ResidentShow;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active', 'password.changed', 'role:jamaat_admin'])
    ->prefix('jamaat')
    ->name('jamaat.')
    ->group(function () {
        Route::livewire('/households', HouseholdIndex::class)->middleware('can:households.view')->name('households.index');
        Route::livewire('/households/create', HouseholdForm::class)->middleware('can:households.manage')->name('households.create');
        Route::livewire('/households/{household}/edit', HouseholdForm::class)->middleware('can:households.manage')->name('households.edit');
        Route::livewire('/households/{household}', HouseholdShow::class)->middleware('can:households.view')->name('households.show');

        Route::livewire('/areas', AreaIndex::class)->middleware('can:households.view')->name('areas.index');

        Route::livewire('/residents', ResidentIndex::class)->middleware('can:residents.view')->name('residents.index');
        Route::livewire('/residents/create', ResidentForm::class)->middleware('can:residents.manage')->name('residents.create');
        Route::livewire('/residents/{resident}/edit', ResidentForm::class)->middleware('can:residents.manage')->name('residents.edit');
        Route::livewire('/residents/{resident}', ResidentShow::class)->middleware('can:residents.view')->name('residents.show');
    });
