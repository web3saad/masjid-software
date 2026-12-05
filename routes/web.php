<?php

use App\Core\Http\HomeController;
use App\Core\Localization\LocaleController;
use Illuminate\Support\Facades\Route;

/*
| Only cross-cutting routes live here. Each module registers its own routes
| from app/Modules/<Module>/routes.php via its service provider.
| Login, logout and password confirmation are registered by Laravel Fortify.
*/

Route::get('/', HomeController::class)->name('home');

Route::post('/locale', [LocaleController::class, 'update'])
    ->middleware('throttle:30,1')
    ->name('locale.update');
