<?php

namespace App\Modules\Events\Enums;

use App\Core\Support\Enums\HasLabel;

enum EventStatus: string
{
    use HasLabel;

    case Scheduled = 'scheduled';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function tone(): string
    {
        return match ($this) {
            self::Scheduled => 'info',
            self::Completed => 'success',
            self::Cancelled => 'danger',
        };
    }
}
