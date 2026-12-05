<?php

use App\Core\Auth\LoginEvent;
use App\Core\Auth\LoginHistory;
use App\Models\User;

it('shows the login page and has no registration route', function () {
    $this->get('/login')->assertOk()->assertSee('name="login"', false);
    $this->get('/register')->assertNotFound();
});

it('logs an admin in by username and lands on the Jamaat dashboard', function () {
    $admin = User::factory()->admin()->create(['username' => 'admin1']);

    $this->post('/login', ['login' => 'admin1', 'password' => 'password123'])
        ->assertRedirect('/');

    $this->assertAuthenticatedAs($admin);
    $this->get('/')->assertRedirect(route('jamaat.dashboard'));
});

it('logs a user in by email, case-insensitively', function () {
    $teacher = User::factory()->teacher()->create(['email' => 'ustad@example.test']);

    $this->post('/login', ['login' => 'USTAD@example.test', 'password' => 'password123']);

    $this->assertAuthenticatedAs($teacher);
    $this->get('/')->assertRedirect(route('madrasa.my.dashboard'));
});

it('rejects a wrong password with a generic message and records it', function () {
    User::factory()->admin()->create(['username' => 'admin1']);

    $this->post('/login', ['login' => 'admin1', 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['login' => __('auth.failed')]);

    $this->assertGuest();
    expect(LoginHistory::where('event', LoginEvent::LoginFailed)->where('username_attempted', 'admin1')->exists())->toBeTrue();
});

it('refuses a deactivated account with the same generic message', function () {
    User::factory()->admin()->inactive()->create(['username' => 'gone']);

    $this->post('/login', ['login' => 'gone', 'password' => 'password123'])
        ->assertSessionHasErrors(['login' => __('auth.failed')]);

    $this->assertGuest();
});

it('refuses an account that has no role', function () {
    User::factory()->create(['username' => 'norole']);

    $this->post('/login', ['login' => 'norole', 'password' => 'password123'])->assertSessionHasErrors('login');
    $this->assertGuest();
});

it('rate-limits repeated failed logins', function () {
    User::factory()->admin()->create(['username' => 'admin1']);

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['login' => 'admin1', 'password' => 'nope']);
    }

    $this->post('/login', ['login' => 'admin1', 'password' => 'password123'])->assertStatus(429);
    $this->assertGuest();
});

it('records successful logins and updates last login time', function () {
    $admin = User::factory()->admin()->create(['username' => 'admin1']);

    $this->post('/login', ['login' => 'admin1', 'password' => 'password123']);

    expect($admin->fresh()->last_login_at)->not->toBeNull()
        ->and(LoginHistory::where('user_id', $admin->id)->where('event', LoginEvent::LoginSuccess)->exists())->toBeTrue();
});

it('sends a user with a temporary password to the change-password screen first', function () {
    $user = User::factory()->teacher()->mustChangePassword()->create();

    $this->actingAs($user)->get(route('madrasa.my.dashboard'))->assertRedirect(route('password.change'));
    $this->actingAs($user)->get(route('profile'))->assertRedirect(route('password.change'));
    $this->actingAs($user)->get(route('password.change'))->assertOk();
});

it('logs a deactivated user out on their next request', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user)->get(route('jamaat.dashboard'))->assertOk();

    $user->forceFill(['is_active' => false])->save();

    $this->actingAs($user)->get(route('jamaat.dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('copies the language chosen on the login page to the account at first login', function () {
    User::factory()->admin()->create(['username' => 'admin1', 'locale' => 'en']);

    $this->withSession(['locale' => 'ml'])->post('/login', ['login' => 'admin1', 'password' => 'password123']);

    expect(User::where('username', 'admin1')->value('locale'))->toBe('ml');
});
