<?php

use App\Core\CoreServiceProvider;
use App\Modules\Account\AccountServiceProvider;
use App\Modules\Accounting\AccountingServiceProvider;
use App\Modules\Admin\AdminServiceProvider;
use App\Modules\Community\CommunityServiceProvider;
use App\Modules\Events\EventsServiceProvider;
use App\Modules\Jamaat\JamaatServiceProvider;
use App\Modules\Madrasa\MadrasaServiceProvider;
use App\Modules\Marriage\MarriageServiceProvider;
use App\Modules\Platform\PlatformServiceProvider;
use App\Modules\Registry\RegistryServiceProvider;
use App\Modules\Reports\ReportsServiceProvider;
use App\Modules\Welfare\WelfareServiceProvider;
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
    MarriageServiceProvider::class,
    WelfareServiceProvider::class,
    RegistryServiceProvider::class,
    EventsServiceProvider::class,
    MadrasaServiceProvider::class,
    ReportsServiceProvider::class,
    PlatformServiceProvider::class,
];
