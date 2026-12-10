<?php

namespace App\Modules\Community\Enums;

use App\Core\Support\Enums\HasLabel;

enum Residence: string
{
    use HasLabel;

    case India = 'india';
    case Nri = 'nri';
}
