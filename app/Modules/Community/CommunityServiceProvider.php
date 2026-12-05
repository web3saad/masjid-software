<?php

namespace App\Modules\Community;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** Households, residents and areas (/jamaat/households, /jamaat/residents, /jamaat/areas). */
class CommunityServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::addNamespace('community', classNamespace: 'App\Modules\Community\Livewire', classPath: app_path('Modules/Community/Livewire'), classViewPath: resource_path('views/community'));

        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
