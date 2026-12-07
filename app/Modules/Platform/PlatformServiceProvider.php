<?php

namespace App\Modules\Platform;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** The SaaS side: masjid sign-up, subscriptions, and the platform console. */
class PlatformServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::addNamespace('platform', classNamespace: 'App\Modules\Platform\Livewire', classPath: app_path('Modules/Platform/Livewire'), classViewPath: resource_path('views/platform'));

        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
