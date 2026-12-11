<?php

namespace App\Providers;

use App\Core\Auth\Actions\ResetForgottenPassword;
use App\Core\Auth\Responses\NeutralResetLinkResponse;
use App\Core\Tenancy\MasjidScope;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;

/**
 * Fortify provides the login / logout / password-confirmation backend.
 * Registration is disabled in config/fortify.php — there is no public sign-up.
 */
class FortifyServiceProvider extends ServiceProvider
{
    private static ?string $timingHash = null;

    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));

        // Forgot password: the e-mailed link, the new-password page, and one neutral answer
        // for "sent" and "no such address" alike.
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::resetUserPasswordsUsing(ResetForgottenPassword::class);
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class, NeutralResetLinkResponse::class);
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, NeutralResetLinkResponse::class);

        // Fortify's default confirmation looks the user up by config('fortify.username'),
        // but 'login' is only a form field, not a column. Check the signed-in user directly.
        Fortify::confirmPasswordsUsing(
            fn (User $user, ?string $password): bool => is_string($password) && Hash::check($password, $user->password)
        );

        // Login with username OR email. Inactive accounts and accounts without a role
        // fail with the same generic message, so account state is never revealed.
        Fortify::authenticateUsing(function (Request $request): ?User {
            $login = Str::lower(trim((string) $request->input('login')));
            $password = (string) $request->input('password');

            $user = User::query()->withoutGlobalScope(MasjidScope::class) // usernames are global; the masjid follows from the account
                ->where('username', $login)
                ->orWhere(fn ($q) => $q->whereNotNull('email')->where('email', $login))
                ->first();

            if (! $user) {
                // Spend the same time as a real check so response time doesn't reveal valid usernames.
                Hash::check($password, self::$timingHash ??= Hash::make(Str::random(32)));

                return null;
            }

            if (! Hash::check($password, $user->password) || ! $user->is_active || ($user->primaryRole() === null && ! $user->isPlatformAdmin())) {
                return null;
            }

            return $user;
        });

        RateLimiter::for('login', function (Request $request) {
            $login = Str::transliterate(Str::lower((string) $request->input('login')));

            return [
                Limit::perMinute(5)->by($login.'|'.$request->ip()),
                Limit::perMinute(20)->by('ip|'.$request->ip()),
            ];
        });

        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by((string) $request->session()->get('login.id')));
    }
}
