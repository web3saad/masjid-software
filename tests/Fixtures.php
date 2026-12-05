<?php

use App\Models\User;
use App\Modules\Community\Enums\RelationToHead;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;

/**
 * One record of every routable model, keyed by route parameter name.
 * The route sweep uses it to open every show/edit page with a real record.
 *
 * @return array<string, int|string>
 */
function routeFixtures(User $admin): array
{
    $household = Household::factory()->create();
    $resident = Resident::factory()->create(['household_id' => $household->id, 'relation_to_head' => RelationToHead::Head]);
    $household->update(['head_resident_id' => $resident->id]);

    $ids = [
        'user' => $admin->id,
        'household' => $household->id,
        'resident' => $resident->id,
    ];

    foreach (glob(__DIR__.'/Fixtures/*.php') as $file) {
        $ids = array_merge($ids, (require $file)($admin, $household, $resident));
    }

    return $ids;
}
