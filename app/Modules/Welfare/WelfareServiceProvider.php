<?php

namespace App\Modules\Welfare;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** Welfare requests, verification, decisions and payments (/jamaat/welfare). */
class WelfareServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::addNamespace('welfare', classNamespace: 'App\Modules\Welfare\Livewire', classPath: app_path('Modules/Welfare/Livewire'), classViewPath: resource_path('views/welfare'));

        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
