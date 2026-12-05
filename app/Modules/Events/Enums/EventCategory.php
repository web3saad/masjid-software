<?php

namespace App\Modules\Events\Enums;

use App\Core\Support\Enums\HasLabel;

enum EventCategory: string
{
    use HasLabel;

    case Religious = 'religious';
    case Community = 'community';
    case Madrasa = 'madrasa';
    case Meeting = 'meeting';
    case Other = 'other';

    public function tone(): string
    {
        return match ($this) {
            self::Religious => 'accent',
            self::Community => 'success',
            self::Madrasa => 'info',
            self::Meeting => 'neutral',
            self::Other => 'neutral',
        };
    }
}
