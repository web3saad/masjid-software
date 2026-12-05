<?php

namespace App\Modules\Accounting\Enums;

use App\Core\Support\Enums\HasLabel;

enum DueStatus: string
{
    use HasLabel;

    case Due = 'due';
    case Partial = 'partial';
    case Paid = 'paid';
    case Waived = 'waived';

    public function tone(): string
    {
        return match ($this) {
            self::Due => 'warning',
            self::Partial => 'info',
            self::Paid => 'success',
            self::Waived => 'neutral',
        };
    }
}
