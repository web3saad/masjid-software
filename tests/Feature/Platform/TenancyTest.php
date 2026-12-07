<?php

use App\Core\Tenancy\Tenancy;
use App\Models\User;
use App\Modules\Accounting\Models\Fund;
use App\Modules\Community\Models\Household;
use App\Modules\Platform\Enums\MasjidStatus;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Support\Facades\Validator;

/** Runs the callback as another, freshly created masjid and returns [masjid, result]. */
function inOtherMasjid(callable $callback): array
{
    $other = makeMasjid(['name' => 'Other Jamaat']);

    return [$other, app(Tenancy::class)->run($other, $callback)];
}

it('keeps each masjid\'s records to itself', function () {
    $mine = Household::factory()->create();
    [, $theirs] = inOtherMasjid(fn () => Household::factory()->create());

    expect(Household::query()->pluck('id')->all())->toBe([$mine->id])
        ->and($theirs->masjid_id)->not->toBe($mine->masjid_id)
        ->and(Household::query()->withoutGlobalScopes()->count())->toBe(2);
});

it('returns 404 for another masjid\'s record in a URL', function () {
    $admin = User::factory()->admin()->create();
    $mine = Household::factory()->create();
    [, $theirs] = inOtherMasjid(fn () => Household::factory()->create());

    $this->actingAs($admin)->get(route('jamaat.households.show', $mine))->assertOk();
    $this->actingAs($admin)->get(route('jamaat.households.show', $theirs->id))->assertNotFound();
});

it('rejects another masjid\'s ids in exists validation', function () {
    $mine = Household::factory()->create();
    [, $theirs] = inOtherMasjid(fn () => Household::factory()->create());

    expect(Validator::make(['id' => $mine->id], ['id' => 'exists:households,id'])->passes())->toBeTrue()
        ->and(Validator::make(['id' => $theirs->id], ['id' => 'exists:households,id'])->passes())->toBeFalse();
});

it('lets every masjid use the same codes', function () {
    (new ReferenceDataSeeder)->run();
    inOtherMasjid(fn () => (new ReferenceDataSeeder)->run());

    expect(Fund::query()->where('code', 'GENERAL')->count())->toBe(1)
        ->and(Fund::query()->withoutGlobalScopes()->where('code', 'GENERAL')->count())->toBe(2)
        ->and(Validator::make(['code' => 'GENERAL'], ['code' => 'unique:funds,code'])->passes())->toBeFalse();
});

it('keeps usernames unique across all masjids', function () {
    inOtherMasjid(fn () => User::factory()->create(['username' => 'taken']));

    expect(Validator::make(['u' => 'taken'], ['u' => 'unique:users,username'])->passes())->toBeFalse();
});

it('sends a masjid whose trial is over to the subscription page', function () {
    $admin = User::factory()->admin()->create();
    $admin->masjid->forceFill(['status' => MasjidStatus::Trial, 'trial_ends_at' => now()->subDay()])->save();

    $this->actingAs($admin)->get(route('jamaat.dashboard'))->assertRedirect(route('subscription'));
    $this->actingAs($admin)->get(route('subscription'))->assertOk();
});

it('sends a suspended masjid to the subscription page', function () {
    $admin = User::factory()->admin()->create();
    $admin->masjid->forceFill(['status' => MasjidStatus::Suspended, 'suspended_reason' => 'Unpaid'])->save();

    $this->actingAs($admin)->get(route('jamaat.dashboard'))->assertRedirect(route('subscription'));
});

it('keeps a lapsed paid masjid working during the grace days', function () {
    $admin = User::factory()->admin()->create();
    $admin->masjid->forceFill(['status' => MasjidStatus::Active, 'paid_until' => now()->subDays(2)])->save();

    $this->actingAs($admin)->get(route('jamaat.dashboard'))->assertOk();
});

it('generates monthly dues for every masjid that may use the system', function () {
    $this->artisan('app:generate-dues')->assertSuccessful();
});
