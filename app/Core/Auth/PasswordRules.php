<?php

namespace App\Core\Auth;

use Closure;
use Illuminate\Validation\Rules\Password;

final class PasswordRules
{
    /**
     * At least 10 characters with letters and numbers, and not the username.
     *
     * @return list<mixed>
     */
    public static function rules(?string $username = null): array
    {
        return [
            'required',
            'string',
            'confirmed',
            Password::min(10)->letters()->numbers(),
            function (string $attribute, mixed $value, Closure $fail) use ($username): void {
                if ($username !== null && mb_strtolower((string) $value) === mb_strtolower($username)) {
                    $fail(__('validation.custom.password.not_username'));
                }
            },
        ];
    }
}
