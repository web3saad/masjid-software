<?php

namespace App\Modules\Marriage\Enums;

use App\Core\Support\Enums\HasLabel;

enum MarriageStatus: string
{
    use HasLabel;

    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderVerification = 'under_verification';
    case DocumentsRequired = 'documents_required';
    case Approved = 'approved';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Archived = 'archived';

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Submitted => 'info',
            self::UnderVerification => 'warning',
            self::DocumentsRequired => 'warning',
            self::Approved => 'success',
            self::Completed => 'success',
            self::Rejected => 'danger',
            self::Archived => 'neutral',
        };
    }
}
