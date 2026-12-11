<?php

use App\Core\Auth\Notifications\ResetPasswordNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(fn () => RateLimiter::clear('reset-email|ustad@example.com'));

it('shows the forgot-password form with the e-mail field', function () {
    $this->get(route('password.request'))->assertOk()->assertSee(route('password.email'), false)->assertSee('name="email"', false);
});

it('e-mails a reset link to an active account, in its own language', function () {
    Notification::fake();
    $user = User::factory()->teacher()->create(['email' => 'ustad@example.com', 'locale' => 'kn']);

    $this->post(route('password.email'), ['email' => 'Ustad@Example.com'])
        ->assertRedirect()->assertSessionHas('status', __('auth.forgot.sent'));

    Notification::assertSentTo($user, ResetPasswordNotification::class, fn ($n) => $n->locale === 'kn');
});

it('gives the same answer for an unknown address, a deactivated account and an account with no e-mail', function () {
    Notification::fake();
    User::factory()->teacher()->inactive()->create(['email' => 'gone@example.com']);
    User::factory()->teacher()->create(['email' => null, 'username' => 'noemail']);

    foreach (['nobody@example.com', 'gone@example.com'] as $email) {
        $this->post(route('password.email'), ['email' => $email])
            ->assertRedirect()->assertSessionHas('status', __('auth.forgot.sent'))->assertSessionHasNoErrors();
    }

    $this->post(route('password.email'), ['email' => ''])->assertSessionHasErrors('email'); // an empty box is an ordinary form error

    Notification::assertNothingSent();
});

it('allows only 3 reset e-mails an hour for one address', function () {
    Notification::fake();
    $user = User::factory()->teacher()->create(['email' => 'ustad@example.com']);

    foreach (range(1, 5) as $i) {
        // The broker itself waits a minute between links for one user; clear it to test our own limit.
        DB::table('password_reset_tokens')->delete();
        $this->post(route('password.email'), ['email' => 'ustad@example.com'])->assertSessionHas('status', __('auth.forgot.sent'));
    }

    Notification::assertSentToTimes($user, ResetPasswordNotification::class, 3);
});

it('builds an e-mail whose button opens the reset page for that address', function () {
    $user = User::factory()->teacher()->create(['email' => 'ustad@example.com', 'name' => 'Ustad Ali']);
    $mail = (new ResetPasswordNotification('tok123'))->toMail($user);

    expect($mail->actionUrl)->toContain('/reset-password/tok123')->toContain(urlencode('ustad@example.com'))
        ->and($mail->subject)->toBe(__('mail.reset.subject'))
        ->and($mail->greeting)->toContain('Ustad Ali');
});

it('lets the user choose a new password with the e-mailed link, once', function () {
    $user = User::factory()->teacher()->mustChangePassword()->create(['email' => 'ustad@example.com', 'username' => 'ustad']);
    $token = Password::broker()->createToken($user);
    DB::table(config('session.table'))->insert(['id' => 'old', 'user_id' => $user->id, 'ip_address' => '1.1.1.1', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()]);

    $this->get(route('password.reset', ['token' => $token, 'email' => 'ustad@example.com']))->assertOk()->assertSee($token, false);

    $this->post(route('password.update'), ['token' => $token, 'email' => 'ustad@example.com', 'password' => 'NewSecret2026', 'password_confirmation' => 'NewSecret2026'])
        ->assertRedirect(route('login'));

    $user->refresh();
    expect(Hash::check('NewSecret2026', $user->password))->toBeTrue()
        ->and($user->must_change_password)->toBeFalse()
        ->and(DB::table(config('session.table'))->where('user_id', $user->id)->count())->toBe(0);

    // The same link cannot be used again.
    $this->post(route('password.update'), ['token' => $token, 'email' => 'ustad@example.com', 'password' => 'Another2026Pass', 'password_confirmation' => 'Another2026Pass'])
        ->assertSessionHasErrors('email');
    expect(Hash::check('NewSecret2026', $user->refresh()->password))->toBeTrue();
});

it('refuses a weak password, a password equal to the username, a wrong token and a deactivated account', function () {
    $user = User::factory()->teacher()->create(['email' => 'ustad@example.com', 'username' => 'ustad12345']);
    $token = Password::broker()->createToken($user);
    $reset = fn (string $tok, string $pw) => $this->post(route('password.update'), ['token' => $tok, 'email' => 'ustad@example.com', 'password' => $pw, 'password_confirmation' => $pw]);

    $reset($token, 'short')->assertSessionHasErrors('password');
    $reset($token, 'Ustad12345')->assertSessionHasErrors('password');
    $reset('wrong-token', 'NewSecret2026')->assertSessionHasErrors('email');

    $user->forceFill(['is_active' => false])->save();
    $reset($token, 'NewSecret2026')->assertSessionHasErrors('email');

    expect(Hash::check('password123', $user->refresh()->password))->toBeTrue();
});
