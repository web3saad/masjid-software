<?php

namespace App\Modules\Community\Enums;

use App\Core\Support\Enums\HasLabel;

enum Gender: string
{
    use HasLabel;

    case Male = 'male';
    case Female = 'female';
}
