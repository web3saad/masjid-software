<?php

namespace App\Modules\Welfare\Enums;

use App\Core\Support\Enums\HasLabel;

enum WelfareCategory: string
{
    use HasLabel;

    case Medical = 'medical';
    case Financial = 'financial';
    case Education = 'education';
    case Emergency = 'emergency';
    case Other = 'other';
}
