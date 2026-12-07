<?php

namespace App\Core\Auth\Listeners;

use App\Core\Auth\LoginEvent;
use App\Core\Auth\LoginHistory;
use App\Core\Tenancy\MasjidScope;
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

        $this->write(LoginEvent::LoginSuccess, $user->id, $user->username, $user->masjid_id);
    }

    public function handleFailed(Failed $event): void
    {
        // The custom login check gives no user back on failure: find the account the attempt
        // named, so its masjid sees the attempt in its own login history.
        $login = Str::lower(trim((string) ($event->credentials['login'] ?? '')));
        $user = $event->user ?? ($login === '' ? null : User::query()->withoutGlobalScope(MasjidScope::class)
            ->where('username', $login)
            ->orWhere(fn ($q) => $q->whereNotNull('email')->where('email', $login))
            ->first(['id', 'masjid_id']));

        $this->write(LoginEvent::LoginFailed, $user?->getAuthIdentifier(), $event->credentials['login'] ?? null, $user?->masjid_id);
    }

    public function handleLockout(Lockout $event): void
    {
        $this->write(LoginEvent::Lockout, null, $event->request->input('login'));
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user) {
            $this->write(LoginEvent::Logout, $event->user->getAuthIdentifier(), $event->user->username ?? null, $event->user->masjid_id ?? null);
        }
    }

    private function write(LoginEvent $event, int|string|null $userId, mixed $attempted, ?int $masjidId = null): void
    {
        // Stamped with the user's masjid: at sign-in the current masjid is not known yet.
        LoginHistory::query()->forceCreate([
            'masjid_id' => $masjidId,
            'user_id' => $userId,
            'username_attempted' => is_string($attempted) ? Str::limit($attempted, 185, '') : null,
            'event' => $event,
            'ip_address' => $this->request->ip(),
            'user_agent' => Str::limit((string) $this->request->userAgent(), 250, ''),
        ]);
    }
}
