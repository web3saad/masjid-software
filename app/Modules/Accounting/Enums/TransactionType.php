<?php

namespace App\Modules\Accounting\Enums;

use App\Core\Support\Enums\HasLabel;

enum TransactionType: string
{
    use HasLabel;

    case Income = 'income';
    case Expense = 'expense';
    case AccountTransfer = 'account_transfer';
    case FundTransfer = 'fund_transfer';
    case OpeningBalance = 'opening_balance';
    case Reversal = 'reversal';

    public function tone(): string
    {
        return match ($this) {
            self::Income => 'success',
            self::Expense => 'danger',
            self::AccountTransfer => 'info',
            self::FundTransfer => 'info',
            self::OpeningBalance => 'neutral',
            self::Reversal => 'warning',
        };
    }
}
