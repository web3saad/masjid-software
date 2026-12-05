<?php

namespace App\Modules\Accounting\Enums;

use App\Core\Support\Enums\HasLabel;

enum AccountType: string
{
    use HasLabel;

    case Cash = 'cash';
    case Bank = 'bank';
}
