<?php

namespace App\Modules\Accounting\Enums;

use App\Core\Support\Enums\HasLabel;

enum PaymentMethod: string
{
    use HasLabel;

    case Cash = 'cash';
    case Upi = 'upi';
    case BankTransfer = 'bank_transfer';
    case Cheque = 'cheque';
    case Card = 'card';
    case Other = 'other';
}
