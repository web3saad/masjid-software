<?php

namespace App\Modules\Madrasa\Examinations\Enums;

use App\Core\Support\Enums\HasLabel;

enum ExamStatus: string
{
    use HasLabel;

    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case MarksEntry = 'marks_entry';
    case Review = 'review';
    case Published = 'published';
    case Archived = 'archived';

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Scheduled => 'info',
            self::MarksEntry => 'warning',
            self::Review => 'warning',
            self::Published => 'success',
            self::Archived => 'neutral',
        };
    }
}
