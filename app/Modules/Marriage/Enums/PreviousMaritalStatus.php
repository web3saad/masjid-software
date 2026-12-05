<?php

namespace App\Modules\Marriage\Enums;

use App\Core\Support\Enums\HasLabel;

enum PreviousMaritalStatus: string
{
    use HasLabel;

    case NeverMarried = 'never_married';
    case Divorced = 'divorced';
    case Widowed = 'widowed';
}
