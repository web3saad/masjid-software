<?php

namespace App\Core\Auth\Actions;

use App\Core\Auth\PasswordRules;
use App\Core\Auth\UserAccountService;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

/** Sets the new password chosen on the "reset password" page (the e-mailed link was already checked). */
class ResetForgottenPassword implements ResetsUserPasswords
{
    public function __construct(private readonly UserAccountService $accounts) {}

    /** @param  User  $user */
    public function reset($user, array $input): void
    {
        if (! $user->is_active) {
            throw ValidationException::withMessages(['email' => __('passwords.token')]);
        }

        Validator::make($input, ['password' => PasswordRules::rules($user->username)])->validate();

        $user->forceFill([
            'password' => $input['password'],
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        // Whoever else is signed in as this user (maybe the person who forgot it) is signed out.
        $this->accounts->endSessions($user);
    }
}
