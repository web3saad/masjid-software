<?php

use App\Modules\Reports\Http\ReportDownloadController;
use App\Modules\Reports\Livewire\JamaatReports;
use App\Modules\Reports\Livewire\MadrasaReports;
use App\Modules\Reports\Livewire\Viewer;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active', 'password.changed'])->group(function () {
    Route::livewire('/jamaat/reports', JamaatReports::class)
        ->middleware(['role:jamaat_admin', 'can:jamaat.reports'])
        ->name('jamaat.reports');

    Route::livewire('/madrasa/reports', MadrasaReports::class)
        ->middleware(['role:jamaat_admin|teacher', 'can:madrasa.reports'])
        ->name('madrasa.reports');

    // Each report checks its own permission.
    Route::middleware('role:jamaat_admin|teacher')->group(function () {
        Route::livewire('/reports/{report}', Viewer::class)->name('reports.show');
        Route::get('/reports/{report}/download/{format}', ReportDownloadController::class)
            ->whereIn('format', ['csv', 'print'])
            ->middleware(['throttle:30,1', 'doc.locale'])
            ->name('reports.download');
    });
});
