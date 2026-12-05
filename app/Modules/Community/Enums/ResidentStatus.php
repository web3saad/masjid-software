<?php

namespace App\Modules\Community\Enums;

use App\Core\Support\Enums\HasLabel;

enum ResidentStatus: string
{
    use HasLabel;

    case Active = 'active';
    case Inactive = 'inactive';
    case Relocated = 'relocated';
    case Deceased = 'deceased';

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Inactive => 'neutral',
            self::Relocated => 'info',
            self::Deceased => 'neutral',
        };
    }
}
