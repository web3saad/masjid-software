<?php

namespace App\Modules\Marriage\Enums;

use App\Core\Support\Enums\HasLabel;

enum VerificationStatus: string
{
    use HasLabel;

    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Verified => 'success',
            self::Rejected => 'danger',
        };
    }
}
