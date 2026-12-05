<?php

namespace App\Modules\Welfare\Enums;

use App\Core\Support\Enums\HasLabel;

enum WelfareStatus: string
{
    use HasLabel;

    case Submitted = 'submitted';
    case UnderVerification = 'under_verification';
    case Approved = 'approved';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Rejected = 'rejected';
    case Closed = 'closed';

    public function tone(): string
    {
        return match ($this) {
            self::Submitted => 'info',
            self::UnderVerification => 'warning',
            self::Approved => 'success',
            self::PartiallyPaid => 'info',
            self::Paid => 'success',
            self::Rejected => 'danger',
            self::Closed => 'neutral',
        };
    }
}
