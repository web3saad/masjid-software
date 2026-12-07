<?php

namespace App\Modules\Reports;

use App\Core\Reports\ReportRegistry;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** Report registry, viewer, CSV and print downloads (/reports, /jamaat/reports, /madrasa/reports). */
class ReportsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ReportRegistry::class);
    }

    public function boot(): void
    {
        Livewire::addNamespace('reports', classNamespace: 'App\Modules\Reports\Livewire', classPath: app_path('Modules/Reports/Livewire'), classViewPath: resource_path('views/reports'));

        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
