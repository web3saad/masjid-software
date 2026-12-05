<?php

namespace App\Modules\Accounting\Enums;

use App\Core\Support\Enums\HasLabel;

enum FundType: string
{
    use HasLabel;

    case General = 'general';
    case Zakat = 'zakat';
    case Restricted = 'restricted';

    public function tone(): string
    {
        return match ($this) {
            self::General => 'success',
            self::Zakat => 'accent',
            self::Restricted => 'info',
        };
    }
}
