<?php

namespace App\Modules\Madrasa\Examinations\Enums;

use App\Core\Support\Enums\HasLabel;

enum MarkStatus: string
{
    use HasLabel;

    case Draft = 'draft';
    case Submitted = 'submitted';

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Submitted => 'success',
        };
    }
}
