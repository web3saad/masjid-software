<?php

namespace App\Modules\Account;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** The signed-in user's own account: profile, password, sessions. */
class AccountServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::addNamespace('account', classNamespace: 'App\\Modules\\Account\\Livewire', classPath: app_path('Modules/Account/Livewire'), classViewPath: resource_path('views/account'));

        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
