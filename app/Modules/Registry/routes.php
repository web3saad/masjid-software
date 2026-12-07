<?php

use App\Modules\Registry\Livewire\Births;
use App\Modules\Registry\Livewire\Deaths;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active', 'password.changed', 'role:jamaat_admin'])
    ->prefix('jamaat')
    ->name('jamaat.')
    ->group(function () {
        Route::livewire('/births', Births\Index::class)->middleware('can:registry.view')->name('births.index');
        Route::livewire('/births/create', Births\Form::class)->middleware('can:registry.manage')->name('births.create');
        Route::livewire('/births/{birth}', Births\Show::class)->middleware('can:registry.view')->name('births.show');

        Route::livewire('/deaths', Deaths\Index::class)->middleware('can:registry.view')->name('deaths.index');
        Route::livewire('/deaths/create', Deaths\Form::class)->middleware('can:registry.manage')->name('deaths.create');
        Route::livewire('/deaths/{death}', Deaths\Show::class)->middleware('can:registry.view')->name('deaths.show');
    });
