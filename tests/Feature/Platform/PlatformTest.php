<?php

use App\Core\Tenancy\Tenancy;
use App\Models\User;
use App\Modules\Accounting\Models\Fund;
use App\Modules\Platform\Enums\MasjidStatus;
use App\Modules\Platform\Livewire\Masjids\Show;
use App\Modules\Platform\Livewire\Plans;
use App\Modules\Platform\Livewire\Register;
use App\Modules\Platform\Models\Masjid;
use App\Modules\Platform\Models\Plan;
use Livewire\Livewire;

function registrationForm(array $overrides = []): array
{
    return $overrides + [
        'masjid_name' => 'Masjid Al Noor',
        'city' => 'Udupi',
        'contact_name' => 'Abdul Rahman',
        'phone' => '9876543210',
        'email' => 'noor@example.test',
        'username' => 'alnoor',
        'password' => 'Strong-Pass-2026!',
        'password_confirmation' => 'Strong-Pass-2026!',
        'terms' => true,
    ];
}

it('lets a masjid register, start a trial and sign straight in', function () {
    app(Tenancy::class)->set(null);
    $component = Livewire::test(Register::class);

    foreach (registrationForm() as $field => $value) {
        $component->set($field, $value);
    }

    $component->call('register')->assertHasNoErrors()->assertRedirect(route('home'));

    $masjid = Masjid::query()->where('name', 'Masjid Al Noor')->firstOrFail();
    $user = User::query()->withoutGlobalScopes()->where('username', 'alnoor')->firstOrFail();

    expect($masjid->status)->toBe(MasjidStatus::Trial)
        ->and($masjid->trial_ends_at->toDateString())->toBe(now()->addDays(config('platform.trial_days'))->toDateString())
        ->and($user->masjid_id)->toBe($masjid->id)
        ->and($user->hasRole('jamaat_admin'))->toBeTrue()
        ->and(Fund::query()->withoutGlobalScopes()->where('masjid_id', $masjid->id)->where('code', 'GENERAL')->exists())->toBeTrue();

    $this->assertAuthenticatedAs($user);
});

it('rejects a username that another masjid already uses', function () {
    User::factory()->create(['username' => 'alnoor']);
    $component = Livewire::test(Register::class);

    foreach (registrationForm() as $field => $value) {
        $component->set($field, $value);
    }

    $component->call('register')->assertHasErrors('username');
});

it('silently ignores bot sign-ups that fill the hidden field', function () {
    $component = Livewire::test(Register::class);

    foreach (registrationForm(['website' => 'http://spam.test']) as $field => $value) {
        $component->set($field, $value);
    }

    $component->call('register');
    expect(Masjid::query()->where('name', 'Masjid Al Noor')->exists())->toBeFalse();
});

it('opens the platform console only to the platform administrator', function () {
    $operator = User::factory()->platformAdmin()->create();
    $admin = User::factory()->admin()->create();
    $masjid = $admin->masjid;

    $this->actingAs($admin)->get(route('platform.dashboard'))->assertForbidden();

    $this->actingAs($operator)->get('/')->assertRedirect(route('platform.dashboard'));
    $this->actingAs($operator)->get(route('platform.dashboard'))->assertOk();
    $this->actingAs($operator)->get(route('platform.masjids.index'))->assertOk()->assertSee($masjid->name);
    $this->actingAs($operator)->get(route('platform.masjids.show', $masjid))->assertOk();
    $this->actingAs($operator)->get(route('platform.plans'))->assertOk();
});

it('lets the platform administrator sign in', function () {
    User::factory()->platformAdmin()->create(['username' => 'operator']);

    $this->post('/login', ['login' => 'operator', 'password' => 'password123'])->assertRedirect('/');
    $this->assertAuthenticated();
});

it('records a payment and extends the paid period by whole months', function () {
    $masjid = makeMasjid(['name' => 'Paying Jamaat', 'status' => MasjidStatus::Trial, 'trial_ends_at' => now()->addDays(3)]);
    $operator = User::factory()->platformAdmin()->create();
    app(Tenancy::class)->set(null);

    Livewire::actingAs($operator)->test(Show::class, ['masjid' => $masjid])
        ->call('openPayment')
        ->set('payment.months', 3)
        ->set('payment.amount', '2997')
        ->call('recordPayment')
        ->assertHasNoErrors();

    $masjid->refresh();
    expect($masjid->status)->toBe(MasjidStatus::Active)
        // The 3 trial days left are kept: the paid period starts the day after the trial ends.
        ->and($masjid->paid_until->toDateString())->toBe(now()->addDays(4)->addMonthsNoOverflow(3)->subDay()->toDateString())
        ->and($masjid->payments()->count())->toBe(1);

    // A second payment continues from the end of the first.
    Livewire::actingAs($operator)->test(Show::class, ['masjid' => $masjid])
        ->call('openPayment')->call('recordPayment')->assertHasNoErrors();

    expect($masjid->refresh()->paid_until->toDateString())
        ->toBe(now()->addDays(4)->addMonthsNoOverflow(3)->addMonthsNoOverflow(1)->subDay()->toDateString());
});

it('starts the paid period today when the trial has already ended', function () {
    $masjid = makeMasjid(['status' => MasjidStatus::Trial, 'trial_ends_at' => now()->subDays(2)]);
    app(Tenancy::class)->set(null);

    app(App\Modules\Platform\Services\SubscriptionService::class)->recordPayment($masjid, [
        'amount' => '299', 'months' => 1, 'method' => 'online', 'paid_on' => now()->toDateString(),
    ]);

    expect($masjid->refresh()->paid_until->toDateString())->toBe(now()->addMonthNoOverflow()->subDay()->toDateString());
});

it('suspends and reactivates a masjid', function () {
    $masjid = makeMasjid(['name' => 'Late Jamaat']);
    $operator = User::factory()->platformAdmin()->create();
    app(Tenancy::class)->set(null);

    Livewire::actingAs($operator)->test(Show::class, ['masjid' => $masjid])
        ->set('suspendReason', 'Payment overdue')->call('suspend')->assertHasNoErrors();
    expect($masjid->refresh()->status)->toBe(MasjidStatus::Suspended);

    Livewire::actingAs($operator)->test(Show::class, ['masjid' => $masjid])->call('reactivate');
    expect($masjid->refresh()->status)->not->toBe(MasjidStatus::Suspended);
});

it('lets the platform administrator add a plan', function () {
    $operator = User::factory()->platformAdmin()->create();
    app(Tenancy::class)->set(null);

    Livewire::actingAs($operator)->test(Plans::class)
        ->call('create')
        ->set('form.name', 'Large')
        ->set('form.price_monthly', '1999')
        ->call('save')
        ->assertHasNoErrors();

    expect(Plan::query()->where('name', 'Large')->exists())->toBeTrue();
});
