<?php

use App\Models\User;
use App\Modules\Account\Livewire\ForcePasswordChange;
use App\Modules\Account\Livewire\Profile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

it('forces a new password and then lets the user in', function () {
    $user = User::factory()->teacher()->mustChangePassword()->create(['username' => 'ustad']);
    $this->actingAs($user);

    Livewire::test(ForcePasswordChange::class)
        ->set('password', 'short')->set('password_confirmation', 'short')
        ->call('save')->assertHasErrors('password');

    Livewire::test(ForcePasswordChange::class)
        ->set('password', 'password123')->set('password_confirmation', 'password123')
        ->call('save')->assertHasErrors('password'); // same as the current (temporary) one

    Livewire::test(ForcePasswordChange::class)
        ->set('password', 'NewSecret2026')->set('password_confirmation', 'NewSecret2026')
        ->call('save')->assertHasNoErrors()->assertRedirect(route('home'));

    $user->refresh();
    expect($user->must_change_password)->toBeFalse()
        ->and(Hash::check('NewSecret2026', $user->password))->toBeTrue();

    $this->get(route('madrasa.my.dashboard'))->assertOk();
});

it('rejects a password equal to the username', function () {
    $user = User::factory()->teacher()->mustChangePassword()->create(['username' => 'ustad12345']);
    $this->actingAs($user);

    Livewire::test(ForcePasswordChange::class)
        ->set('password', 'Ustad12345')->set('password_confirmation', 'Ustad12345')
        ->call('save')->assertHasErrors('password');
});

it('changes the password from the profile only with the current password', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('current_password', 'wrong')
        ->set('password', 'BetterPass2026')->set('password_confirmation', 'BetterPass2026')
        ->call('changePassword')->assertHasErrors('current_password');

    Livewire::test(Profile::class)
        ->set('current_password', 'password123')
        ->set('password', 'BetterPass2026')->set('password_confirmation', 'BetterPass2026')
        ->call('changePassword')->assertHasNoErrors();

    expect(Hash::check('BetterPass2026', $user->fresh()->password))->toBeTrue();
});

it('signs out other devices', function () {
    $user = User::factory()->admin()->create();
    DB::table('user_sessions')->insert([
        ['id' => 'other-1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()],
        ['id' => 'other-2', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()],
    ]);
    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('sessions_password', 'password123')
        ->call('logoutOtherSessions')
        ->assertHasNoErrors();

    expect(DB::table('user_sessions')->where('user_id', $user->id)->whereIn('id', ['other-1', 'other-2'])->count())->toBe(0);
});

it('saves profile details and language', function () {
    $user = User::factory()->admin()->create(['locale' => 'en']);
    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('name', 'New Name')
        ->set('locale', 'kn')
        ->call('saveProfile')
        ->assertRedirect(route('profile'));

    expect($user->fresh()->name)->toBe('New Name')->and($user->fresh()->locale)->toBe('kn');
});

it('confirms the password on the confirm-password screen', function () {
    $user = User::factory()->teacher()->create(['username' => 'confirmer']);
    $this->actingAs($user);

    $this->post(route('password.confirm.store'), ['password' => 'wrong-password'])
        ->assertSessionHasErrors('password');
    expect(session('auth.password_confirmed_at'))->toBeNull();

    $this->post(route('password.confirm.store'), ['password' => 'password123'])
        ->assertSessionHasNoErrors()->assertRedirect();
    expect(session('auth.password_confirmed_at'))->not->toBeNull();
});
