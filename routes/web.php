<?php

use App\Core\Files\FileController;
use App\Core\Http\HomeController;
use App\Core\Http\LegalController;
use App\Core\Localization\LocaleController;
use Illuminate\Support\Facades\Route;

/*
| Only cross-cutting routes live here. Each module registers its own routes
| from app/Modules/<Module>/routes.php via its service provider.
| Login, logout and password confirmation are registered by Laravel Fortify.
*/

Route::get('/', HomeController::class)->name('home');

// Terms of Service and Privacy Policy: public, linked from the landing page, sign-up and login.
Route::get('/terms', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('/privacy', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/refund-policy', [LegalController::class, 'refund'])->name('legal.refund');
Route::get('/contact', [LegalController::class, 'contact'])->name('legal.contact');

Route::post('/locale', [LocaleController::class, 'update'])
    ->middleware('throttle:30,1')
    ->name('locale.update');

Route::middleware(['auth', 'active', 'password.changed', 'throttle:120,1'])->group(function () {
    Route::get('/files/{file:ulid}', [FileController::class, 'show'])->name('files.show');
    Route::get('/files/{file:ulid}/download', [FileController::class, 'download'])->name('files.download');
});
