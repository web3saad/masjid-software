<?php

namespace App\Modules\Madrasa\Teachers\Enums;

use App\Core\Support\Enums\HasLabel;

enum TeacherStatus: string
{
    use HasLabel;

    case Active = 'active';
    case Inactive = 'inactive';

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Inactive => 'neutral',
        };
    }
}
