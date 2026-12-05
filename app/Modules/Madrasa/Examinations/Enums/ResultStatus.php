<?php

namespace App\Modules\Madrasa\Examinations\Enums;

use App\Core\Support\Enums\HasLabel;

enum ResultStatus: string
{
    use HasLabel;

    case Pass = 'pass';
    case Fail = 'fail';
    case Absent = 'absent';
    case Withheld = 'withheld';

    public function tone(): string
    {
        return match ($this) {
            self::Pass => 'success',
            self::Fail => 'danger',
            self::Absent => 'warning',
            self::Withheld => 'neutral',
        };
    }
}
