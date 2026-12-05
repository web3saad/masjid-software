<?php

namespace App\Modules\Madrasa\Attendance\Enums;

use App\Core\Support\Enums\HasLabel;

enum AttendanceStatus: string
{
    use HasLabel;

    case Present = 'present';
    case Absent = 'absent';
    case Leave = 'leave';
    case Late = 'late';

    public function tone(): string
    {
        return match ($this) {
            self::Present => 'success',
            self::Absent => 'danger',
            self::Leave => 'info',
            self::Late => 'warning',
        };
    }
}
