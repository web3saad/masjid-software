<?php

use App\Core\CoreServiceProvider;
use App\Modules\Account\AccountServiceProvider;
use App\Modules\Accounting\AccountingServiceProvider;
use App\Modules\Admin\AdminServiceProvider;
use App\Modules\Community\CommunityServiceProvider;
use App\Modules\Jamaat\JamaatServiceProvider;
use App\Modules\Madrasa\MadrasaServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    CoreServiceProvider::class,
    AccountServiceProvider::class,
    AdminServiceProvider::class,
    JamaatServiceProvider::class,
    CommunityServiceProvider::class,
    AccountingServiceProvider::class,
    MadrasaServiceProvider::class,
];
