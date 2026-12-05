<?php

namespace App\Modules\Jamaat;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** Jamaat administration area (/jamaat). Feature modules add their own routes under it. */
class JamaatServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::addNamespace('jamaat', classNamespace: 'App\\Modules\\Jamaat\\Livewire', classPath: app_path('Modules/Jamaat/Livewire'), classViewPath: resource_path('views/jamaat'));

        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
