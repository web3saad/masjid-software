<?php

use App\Core\Tenancy\Tenancy;
use App\Modules\Platform\Enums\MasjidStatus;
use App\Modules\Platform\Models\Masjid;
use App\Modules\Platform\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

require_once __DIR__.'/Fixtures.php';

/*
| Feature tests run against the MySQL/MariaDB test database (masjid_testing),
| because the schema relies on CHECK constraints and generated columns.
|
| Every feature test works inside one paying masjid (the tenant), so records and
| users created by factories belong to it, as they would in a signed-in request.
*/
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        app(Tenancy::class)->set(makeMasjid());
    })
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

/** A masjid with an open-ended paid subscription unless overridden. */
function makeMasjid(array $attributes = []): Masjid
{
    return Masjid::query()->forceCreate($attributes + [
        'name' => 'Test Jamaat',
        'city' => 'Mangaluru',
        'contact_name' => 'Test Admin',
        'contact_phone' => '9000000000',
        'plan_id' => Plan::query()->value('id'),
        'status' => MasjidStatus::Active,
        'paid_until' => null,
    ]);
}
