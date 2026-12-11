<?php

use App\Core\Tenancy\Tenancy;
use App\Models\User;
use App\Modules\Community\Models\Household;
use App\Modules\Platform\Enums\MasjidStatus;
use App\Modules\Platform\Models\Masjid;
use App\Modules\Platform\Models\SubscriptionPayment;
use App\Modules\Platform\Services\MasjidRegistrationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** A masjid signed up through the real registration, filled with sample data. */
function registeredMasjidWithData(string $username): Masjid
{
    [$masjid] = app(MasjidRegistrationService::class)->register([
        'masjid_name' => 'Masjid '.$username, 'city' => 'Udupi', 'contact_name' => 'Admin', 'phone' => '9000000001',
        'email' => $username.'@example.com', 'username' => $username, 'password' => 'Secret-pass-2026', 'locale' => 'en', 'terms' => true,
    ]);
    test()->artisan('app:sample-data', ['masjid' => $masjid->id])->assertSuccessful();

    return $masjid->refresh();
}

/** @return array<string, int> rows per table that still carry this masjid's id */
function rowsLeftFor(int $masjidId): array
{
    return collect(Schema::getTables())->pluck('name')
        ->filter(fn ($t) => Schema::hasColumn($t, 'masjid_id'))
        ->mapWithKeys(fn ($t) => [$t => DB::table($t)->where('masjid_id', $masjidId)->count()])
        ->filter()
        ->all();
}

it('shows the terms and privacy pages to everyone, with the real rules', function () {
    $this->get(route('legal.terms'))->assertOk()
        ->assertSee('Mahammad Sayad')
        ->assertSee('not refunded', false)
        ->assertSee('14 days')
        ->assertSee('kept for 30 days', false)
        ->assertSee('permanently delete', false);

    $this->get(route('legal.privacy'))->assertOk()
        ->assertSee('Grievance officer')
        ->assertSee('Digital Personal Data Protection Act')
        ->assertSee('30 days');

    $this->get(route('home'))->assertSee(route('legal.terms'))->assertSee(route('legal.privacy'));
    $this->get(route('login'))->assertSee(route('legal.terms'));
});

it('links the legal pages from sign-up and records when the terms were accepted', function () {
    $this->get(route('register'))->assertOk()->assertSee(route('legal.terms'))->assertSee(route('legal.privacy'));

    $masjid = registeredMasjidWithData('newmasjid');

    expect($masjid->terms_accepted_at)->not->toBeNull();
});

it('works out the deletion day from the end of the plan, and never for suspended or complimentary masjids', function () {
    $trial = makeMasjid(['status' => MasjidStatus::Trial, 'trial_ends_at' => '2026-01-10']);
    $paid = makeMasjid(['status' => MasjidStatus::Active, 'paid_until' => '2026-01-10']);
    $free = makeMasjid(['status' => MasjidStatus::Active, 'paid_until' => null]);
    $suspended = makeMasjid(['status' => MasjidStatus::Suspended, 'paid_until' => '2025-01-01']);

    expect($trial->deletesOn()->toDateString())->toBe('2026-02-09')
        ->and($paid->deletesOn()->toDateString())->toBe('2026-02-09')
        ->and($free->deletesOn())->toBeNull()
        ->and($suspended->deletesOn())->toBeNull();

    $due = fn (string $day) => Masjid::dueForDeletion(\Carbon\CarbonImmutable::parse($day))->pluck('id')->all();
    expect($due('2026-02-08'))->not->toContain($trial->id)
        ->and($due('2026-02-09'))->toContain($trial->id, $paid->id)
        ->and($due('2026-02-09'))->not->toContain($free->id, $suspended->id);
});

it('warns an expired masjid on its subscription page when its records will be deleted', function () {
    $admin = User::factory()->admin()->create();
    $admin->masjid->forceFill(['status' => MasjidStatus::Trial, 'trial_ends_at' => now()->subDays(3)])->save();
    $date = now()->subDays(3)->addDays(30)->translatedFormat('d F Y');

    $this->actingAs($admin)->get(route('subscription'))->assertOk()->assertSee('permanently deleted on '.$date, false);
});

it('erases every record of a masjid 30 days after its plan ended, and nothing of anyone else', function () {
    Storage::fake('local');

    $doomed = registeredMasjidWithData('doomed');
    $kept = registeredMasjidWithData('survivor');
    $keptRows = rowsLeftFor($kept->id);

    // An uploaded file, a notification and a payment for the masjid that will be erased.
    $doomedUser = User::query()->withoutGlobalScopes()->where('masjid_id', $doomed->id)->firstOrFail();
    Storage::disk('local')->put('files/doomed.jpg', 'x');
    DB::table('files')->insert([
        'masjid_id' => $doomed->id, 'ulid' => (string) Str::ulid(), 'collection' => 'photo', 'disk' => 'local', 'path' => 'files/doomed.jpg',
        'original_name' => 'p.jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 1, 'checksum_sha256' => str_repeat('a', 64),
        'uploaded_by' => $doomedUser->id, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('notifications')->insert(['id' => (string) Str::uuid(), 'type' => 'test', 'notifiable_type' => $doomedUser->getMorphClass(),
        'notifiable_id' => $doomedUser->id, 'data' => '{}', 'created_at' => now(), 'updated_at' => now()]);
    SubscriptionPayment::query()->forceCreate(['masjid_id' => $doomed->id, 'plan_id' => $doomed->plan_id, 'amount' => 299, 'months' => 1,
        'paid_on' => '2026-01-01', 'period_start' => '2026-01-01', 'period_end' => '2026-01-31', 'method' => 'upi']);

    // Plan ended 31 days ago: past the 30 days. The other masjid ended 29 days ago: not yet.
    $doomed->forceFill(['status' => MasjidStatus::Active, 'paid_until' => now()->subDays(31)])->save();
    $kept->forceFill(['status' => MasjidStatus::Active, 'paid_until' => now()->subDays(29)])->save();

    expect(rowsLeftFor($doomed->id))->toHaveKey('households');

    // A dry run erases nothing.
    $this->artisan('app:purge-expired-masjids', ['--dry-run' => true])->expectsOutputToContain('Would erase #'.$doomed->id)->assertSuccessful();
    expect(rowsLeftFor($doomed->id))->toHaveKey('households');

    $this->artisan('app:purge-expired-masjids')->expectsOutputToContain('Erased #'.$doomed->id)->assertSuccessful();

    // Everything of the erased masjid is gone, except its billing records.
    expect(array_keys(rowsLeftFor($doomed->id)))->toBe(['subscription_payments'])
        ->and(DB::table('notifications')->where('notifiable_id', $doomedUser->id)->count())->toBe(0)
        ->and(DB::table('user_roles')->where('model_id', $doomedUser->id)->count())->toBe(0)
        ->and(Storage::disk('local')->exists('files/doomed.jpg'))->toBeFalse()
        ->and($doomed->refresh()->data_deleted_at)->not->toBeNull()
        ->and($doomed->badge()[1])->toBe(__('platform.status.deleted'));

    // The other masjid is untouched, and the erased one cannot sign in any more.
    expect(rowsLeftFor($kept->id))->toBe($keptRows)
        ->and(app(Tenancy::class)->run($kept, fn () => Household::query()->count()))->toBeGreaterThan(0);
    $this->post(route('login'), ['login' => 'doomed', 'password' => 'Secret-pass-2026'])->assertSessionHasErrors();

    // Running again does nothing more.
    $this->artisan('app:purge-expired-masjids')->expectsOutputToContain('No masjid is due')->assertSuccessful();
});

it('has a refund policy and a contact page that match the terms', function () {
    $this->get(route('legal.refund'))->assertOk()
        ->assertSee('not refundable', false)
        ->assertSee('5 to 7 working days', false)
        ->assertSee('no automatic renewal', false)
        ->assertSee('14 days')
        ->assertSee('30 days');

    $this->get(route('legal.contact'))->assertOk()->assertSee('Mahammad Sayad')->assertSee(route('legal.refund'));

    config(['legal.address' => '12 Main Road, Mangaluru 575001']);
    $this->get(route('legal.contact'))->assertSee('12 Main Road, Mangaluru 575001');

    foreach ([route('home'), route('login')] as $page) {
        $this->get($page)->assertSee(route('legal.refund'))->assertSee(route('legal.contact'));
    }
});
