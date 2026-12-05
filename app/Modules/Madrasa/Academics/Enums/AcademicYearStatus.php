<?php

namespace App\Modules\Madrasa\Academics\Enums;

use App\Core\Support\Enums\HasLabel;

enum AcademicYearStatus: string
{
    use HasLabel;

    case Planning = 'planning';
    case Active = 'active';
    case Closed = 'closed';

    public function tone(): string
    {
        return match ($this) {
            self::Planning => 'info',
            self::Active => 'success',
            self::Closed => 'neutral',
        };
    }
}
