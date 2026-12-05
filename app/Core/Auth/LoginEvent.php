<?php

namespace App\Core\Auth;

use App\Core\Support\Enums\HasLabel;

enum LoginEvent: string
{
    use HasLabel;

    case LoginSuccess = 'login_success';
    case LoginFailed = 'login_failed';
    case Lockout = 'lockout';
    case Logout = 'logout';
    case PasswordChanged = 'password_changed';
    case PasswordReset = 'password_reset';

    public function tone(): string
    {
        return match ($this) {
            self::LoginSuccess => 'success',
            self::LoginFailed => 'danger',
            self::Lockout => 'danger',
            self::Logout => 'neutral',
            self::PasswordChanged => 'info',
            self::PasswordReset => 'warning',
        };
    }
}
