<?php

namespace App\Modules\Accounting;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** Accounts: transactions, approvals, dues, setup and financial years (/jamaat/accounts). */
class AccountingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::addNamespace('accounting', classNamespace: 'App\Modules\Accounting\Livewire', classPath: app_path('Modules/Accounting/Livewire'), classViewPath: resource_path('views/accounting'));

        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
