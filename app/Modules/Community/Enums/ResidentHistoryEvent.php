<?php

namespace App\Modules\Community\Enums;

use App\Core\Support\Enums\HasLabel;

enum ResidentHistoryEvent: string
{
    use HasLabel;

    case Registered = 'registered';
    case Transferred = 'transferred';
    case StatusChanged = 'status_changed';
    case LinkedAsStudent = 'linked_as_student';
    case LinkedAsTeacher = 'linked_as_teacher';

    public function tone(): string
    {
        return match ($this) {
            self::Registered => 'success',
            self::Transferred => 'info',
            self::StatusChanged => 'warning',
            self::LinkedAsStudent => 'info',
            self::LinkedAsTeacher => 'info',
        };
    }
}
