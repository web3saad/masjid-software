<?php

namespace App\Modules\Community\Enums;

use App\Core\Support\Enums\HasLabel;

enum HouseholdStatus: string
{
    use HasLabel;

    case Active = 'active';
    case Inactive = 'inactive';
    case Archived = 'archived';

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Inactive => 'neutral',
            self::Archived => 'warning',
        };
    }
}
