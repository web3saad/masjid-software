<?php

use App\Core\Tenancy\Tenancy;
use App\Models\User;
use App\Modules\Community\Models\Household;
use App\Modules\Madrasa\Students\Models\Student;
use Database\Seeders\ReferenceDataSeeder;

it('fills one masjid with sample data without touching another', function () {
    $mine = app(Tenancy::class)->masjid();
    (new ReferenceDataSeeder)->run();
    User::factory()->admin()->create(['username' => 'saad']);

    $other = makeMasjid(['name' => 'Other Jamaat']);
    app(Tenancy::class)->run($other, fn () => (new ReferenceDataSeeder)->run());

    $this->artisan('app:sample-data', ['masjid' => $mine->id])->assertSuccessful();

    expect(Household::query()->count())->toBe(24)
        ->and(Student::query()->count())->toBeGreaterThan(0)
        ->and(app(Tenancy::class)->run($other, fn () => Household::query()->count()))->toBe(0)
        ->and(User::query()->where('username', 'teacher'.$mine->id)->exists())->toBeTrue();

    // A second run is refused unless forced.
    $this->artisan('app:sample-data', ['masjid' => $mine->id])->assertFailed();
});

it('can fill several masjids, as codes are only unique within a masjid', function () {
    $mine = app(Tenancy::class)->masjid();
    (new ReferenceDataSeeder)->run();
    User::factory()->admin()->create(['username' => 'saad']);
    $other = makeMasjid(['name' => 'Other Jamaat']);
    app(Tenancy::class)->run($other, function () {
        (new ReferenceDataSeeder)->run();
        User::factory()->admin()->create(['username' => 'other-admin']);
    });

    $this->artisan('app:sample-data', ['masjid' => $mine->id])->assertSuccessful();
    $this->artisan('app:sample-data', ['masjid' => $other->id])->assertSuccessful();

    expect(app(Tenancy::class)->run($other, fn () => Household::query()->count()))->toBe(24);
});
