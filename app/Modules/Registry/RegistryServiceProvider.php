<?php

namespace App\Modules\Registry;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** Birth and death registers (/jamaat/births, /jamaat/deaths). */
class RegistryServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::addNamespace('registry', classNamespace: 'App\Modules\Registry\Livewire', classPath: app_path('Modules/Registry/Livewire'), classViewPath: resource_path('views/registry'));

        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
