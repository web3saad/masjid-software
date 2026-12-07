<?php

namespace App\Modules\Events;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** Events calendar and announcements (/jamaat/events, /jamaat/announcements). */
class EventsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::addNamespace('events', classNamespace: 'App\Modules\Events\Livewire', classPath: app_path('Modules/Events/Livewire'), classViewPath: resource_path('views/events'));

        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
