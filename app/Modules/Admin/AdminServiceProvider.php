<?php

namespace App\Modules\Admin;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** User management, settings and audit screens (Jamaat admins only). */
class AdminServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::addNamespace('admin', classNamespace: 'App\\Modules\\Admin\\Livewire', classPath: app_path('Modules/Admin/Livewire'), classViewPath: resource_path('views/admin'));

        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
