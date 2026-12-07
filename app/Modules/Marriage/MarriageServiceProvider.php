<?php

namespace App\Modules\Marriage;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** Marriage applications, documents and the Jamaat marriage register (/jamaat/marriages). */
class MarriageServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::addNamespace('marriage', classNamespace: 'App\Modules\Marriage\Livewire', classPath: app_path('Modules/Marriage/Livewire'), classViewPath: resource_path('views/marriage'));

        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
