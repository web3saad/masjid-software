<?php

namespace App\Modules\Accounting\Http;

use App\Modules\Accounting\Enums\TransactionStatus;
use App\Modules\Accounting\Enums\TransactionType;
use App\Modules\Accounting\Models\Transaction;
use Illuminate\Contracts\View\View;

/** Printable receipt (income) and payment voucher (expense). */
class TransactionPrintController
{
    public function receipt(Transaction $transaction): View
    {
        return $this->document($transaction, TransactionType::Income, 'receipt');
    }

    public function voucher(Transaction $transaction): View
    {
        return $this->document($transaction, TransactionType::Expense, 'voucher');
    }

    private function document(Transaction $transaction, TransactionType $type, string $kind): View
    {
        abort_unless($transaction->type === $type && $transaction->voucher_no !== null, 404);

        $transaction->load(['incomeCategory', 'expenseCategory', 'fund', 'account', 'household.head', 'creator', 'approver', 'contributionAllocations.due']);

        return view('accounting.print.document', [
            't' => $transaction,
            'kind' => $kind,
            'cancelled' => in_array($transaction->status, [TransactionStatus::Reversed], true),
        ]);
    }
}
