<?php

namespace App\Core\Auth\Listeners;

use App\Core\Auth\LoginEvent;
use App\Core\Auth\LoginHistory;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Writes login successes, failures, lockouts and logouts to login_history.
 * Passwords are never recorded.
 */
class RecordAuthenticationEvent
{
    public function __construct(private readonly Request $request) {}

    public function handleLogin(Login $event): void
    {
        /** @var User $user */
        $user = $event->user;

        $updates = ['last_login_at' => now(), 'last_login_ip' => $this->request->ip()];

        // The language chosen on the login page becomes the account's language on first login.
        $chosen = $this->request->hasSession() ? $this->request->session()->get('locale') : null;
        if ($user->last_login_at === null && $chosen && array_key_exists($chosen, config('app.supported_locales'))) {
            $updates['locale'] = $chosen;
        }

        $user->forceFill($updates)->saveQuietly();

        $this->write(LoginEvent::LoginSuccess, $user->id, $user->username);
    }

    public function handleFailed(Failed $event): void
    {
        $this->write(LoginEvent::LoginFailed, $event->user?->getAuthIdentifier(), $event->credentials['login'] ?? null);
    }

    public function handleLockout(Lockout $event): void
    {
        $this->write(LoginEvent::Lockout, null, $event->request->input('login'));
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user) {
            $this->write(LoginEvent::Logout, $event->user->getAuthIdentifier(), $event->user->username ?? null);
        }
    }

    private function write(LoginEvent $event, int|string|null $userId, mixed $attempted): void
    {
        LoginHistory::create([
            'user_id' => $userId,
            'username_attempted' => is_string($attempted) ? Str::limit($attempted, 185, '') : null,
            'event' => $event,
            'ip_address' => $this->request->ip(),
            'user_agent' => Str::limit((string) $this->request->userAgent(), 250, ''),
        ]);
    }
}
