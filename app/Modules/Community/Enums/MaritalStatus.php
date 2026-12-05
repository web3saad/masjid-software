<?php

namespace App\Modules\Community\Enums;

use App\Core\Support\Enums\HasLabel;

enum MaritalStatus: string
{
    use HasLabel;

    case Single = 'single';
    case Married = 'married';
    case Divorced = 'divorced';
    case Widowed = 'widowed';
}
