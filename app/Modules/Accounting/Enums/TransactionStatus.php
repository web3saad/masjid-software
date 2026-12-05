<?php

namespace App\Modules\Accounting\Enums;

use App\Core\Support\Enums\HasLabel;

enum TransactionStatus: string
{
    use HasLabel;

    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Posted = 'posted';
    case Rejected = 'rejected';
    case Reversed = 'reversed';

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::PendingApproval => 'warning',
            self::Posted => 'success',
            self::Rejected => 'danger',
            self::Reversed => 'neutral',
        };
    }
}
