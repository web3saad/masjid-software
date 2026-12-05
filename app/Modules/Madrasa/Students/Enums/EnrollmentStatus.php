<?php

namespace App\Modules\Madrasa\Students\Enums;

use App\Core\Support\Enums\HasLabel;

enum EnrollmentStatus: string
{
    use HasLabel;

    case Active = 'active';
    case Promoted = 'promoted';
    case Retained = 'retained';
    case TransferredOut = 'transferred_out';
    case Graduated = 'graduated';
    case Withdrawn = 'withdrawn';

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Promoted => 'accent',
            self::Retained => 'warning',
            self::TransferredOut => 'info',
            self::Graduated => 'accent',
            self::Withdrawn => 'neutral',
        };
    }
}
