<?php

namespace App\Core\Auth;

use App\Core\Support\Enums\HasLabel;

enum Role: string
{
    use HasLabel;

    case JamaatAdmin = 'jamaat_admin';
    case Teacher = 'teacher';

    public function tone(): string
    {
        return match ($this) {
            self::JamaatAdmin => 'accent',
            self::Teacher => 'info',
        };
    }
}
