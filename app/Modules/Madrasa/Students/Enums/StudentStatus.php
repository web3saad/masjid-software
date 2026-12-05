<?php

namespace App\Modules\Madrasa\Students\Enums;

use App\Core\Support\Enums\HasLabel;

enum StudentStatus: string
{
    use HasLabel;

    case Active = 'active';
    case Graduated = 'graduated';
    case Transferred = 'transferred';
    case Inactive = 'inactive';

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Graduated => 'accent',
            self::Transferred => 'info',
            self::Inactive => 'neutral',
        };
    }
}
