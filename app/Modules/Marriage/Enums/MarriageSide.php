<?php

namespace App\Modules\Marriage\Enums;

use App\Core\Support\Enums\HasLabel;

enum MarriageSide: string
{
    use HasLabel;

    case Groom = 'groom';
    case Bride = 'bride';
    case General = 'general';
}
