<?php

namespace App\Modules\Accounting\Enums;

use App\Core\Support\Enums\HasLabel;

enum FinancialYearStatus: string
{
    use HasLabel;

    case Open = 'open';
    case Closed = 'closed';

    public function tone(): string
    {
        return match ($this) {
            self::Open => 'success',
            self::Closed => 'neutral',
        };
    }
}
