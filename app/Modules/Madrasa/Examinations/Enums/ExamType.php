<?php

namespace App\Modules\Madrasa\Examinations\Enums;

use App\Core\Support\Enums\HasLabel;

enum ExamType: string
{
    use HasLabel;

    case MonthlyTest = 'monthly_test';
    case Quarterly = 'quarterly';
    case HalfYearly = 'half_yearly';
    case Annual = 'annual';
    case Special = 'special';
}
