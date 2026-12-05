<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('creates the first administrator from the command line', function () {
    $this->artisan('app:create-admin', [
        '--name' => 'First Admin',
        '--username' => 'FirstAdmin',
        '--email' => 'first@example.test',
        '--password' => 'StrongPass2026',
    ])->assertSuccessful();

    $user = User::where('username', 'firstadmin')->firstOrFail();

    expect($user->isAdmin())->toBeTrue()
        ->and($user->must_change_password)->toBeFalse()
        ->and(Hash::check('StrongPass2026', $user->password))->toBeTrue();
});

it('refuses a weak administrator password', function () {
    $this->artisan('app:create-admin', [
        '--name' => 'Weak',
        '--username' => 'weak',
        '--password' => 'short',
        '--no-interaction' => true,
    ])->assertFailed();

    expect(User::where('username', 'weak')->exists())->toBeFalse();
});

it('resets a password from the server with a forced change', function () {
    $user = User::factory()->admin()->create(['username' => 'locked', 'is_active' => false]);

    $this->artisan('app:reset-password', ['username' => 'locked'])->assertSuccessful();

    $user->refresh();
    expect($user->must_change_password)->toBeTrue()
        ->and($user->is_active)->toBeTrue()
        ->and(Hash::check('password123', $user->password))->toBeFalse();
});

it('reports translation completeness', function () {
    $this->artisan('lang:check')->assertSuccessful();
});
