<?php

use App\Models\User;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use App\Modules\Marriage\Services\MarriageService;
use App\Modules\Registry\Services\RegistryService;
use App\Modules\Welfare\Services\WelfareService;
use Illuminate\Support\Facades\Auth;

return function (User $admin, Household $household, Resident $resident): array {
    Auth::login($admin);

    $marriage = app(MarriageService::class)->create(
        ['nikah_date' => now()->addMonth()->toDateString(), 'venue' => 'Juma Masjid'],
        ['full_name' => 'Groom Name', 'date_of_birth' => '1998-01-01', 'father_name' => 'Father', 'address' => 'Address'],
        ['full_name' => 'Bride Name', 'date_of_birth' => '2000-01-01', 'father_name' => 'Father', 'address' => 'Address', 'guardian_name' => 'Father'],
        [['full_name' => 'Witness One']],
    );

    $welfare = app(WelfareService::class)->create([
        'applicant_resident_id' => $resident->id,
        'category' => 'medical',
        'requested_amount' => '5000',
        'description' => 'Hospital bills for surgery',
    ]);

    $registry = app(RegistryService::class);
    $birth = $registry->registerBirth(
        ['full_name' => 'New Baby', 'gender' => 'female', 'date_of_birth' => now()->subWeek()->toDateString(), 'relation_to_head' => 'grandchild'],
        ['household_id' => $household->id, 'registered_on' => now()->toDateString()],
    );
    $elder = Resident::factory()->create(['household_id' => $household->id, 'date_of_birth' => '1940-05-01']);
    $death = $registry->registerDeath($elder, ['date_of_death' => now()->subDay()->toDateString(), 'registered_on' => now()->toDateString()])['record'];

    return [
        'marriage' => $marriage->id,
        'document' => 'application',
        'welfare' => $welfare->id,
        'birth' => $birth->id,
        'death' => $death->id,
    ];
};
