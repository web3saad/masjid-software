<?php

namespace App\Modules\Madrasa;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** Madrasa area (/madrasa): admin overview and the teacher workspace. */
class MadrasaServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::addNamespace('madrasa', classNamespace: 'App\\Modules\\Madrasa\\Livewire', classPath: app_path('Modules/Madrasa/Livewire'), classViewPath: resource_path('views/madrasa'));
        Livewire::addNamespace('teaching', classNamespace: 'App\\Modules\\Madrasa\\Teaching\\Livewire', classPath: app_path('Modules/Madrasa/Teaching/Livewire'), classViewPath: resource_path('views/madrasa/teaching'));

        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
