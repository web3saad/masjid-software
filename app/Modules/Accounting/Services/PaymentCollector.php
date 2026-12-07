<?php

namespace App\Modules\Accounting\Services;

use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Accounting\Models\CollectionDue;
use App\Modules\Accounting\Models\IncomeCategory;
use App\Modules\Accounting\Models\Transaction;
use App\Modules\Community\Models\Household;

/**
 * Records money handed over by a household, from the collection screens. Every payment is
 * an ordinary posted income with a receipt; monthly payments clear the oldest pending months
 * first, collection payments go to that collection.
 */
class PaymentCollector
{
    public function __construct(private readonly TransactionService $transactions) {}

    /**
     * @param  array{amount: string, transaction_date: string, payment_method: string, financial_account_id: int|string, reference_no?: ?string}  $payment
     */
    public function monthly(Household $household, array $payment): Transaction
    {
        $category = IncomeCategory::query()->where('is_contribution', true)->where('is_active', true)->orderBy('sort_order')->first()
            ?? throw BusinessRuleException::because('accounting.collections.errors.no_category');

        return $this->transactions->recordIncome($this->income($payment) + [
            'income_category_id' => $category->id,
            'household_id' => $household->id,
            'description' => __('accounting.collections.monthly.description'),
        ]);
    }

    /**
     * @param  array{amount: string, transaction_date: string, payment_method: string, financial_account_id: int|string, reference_no?: ?string}  $payment
     */
    public function forCollection(CollectionDue $due, array $payment): Transaction
    {
        $collection = $due->collection;

        if (! $collection->isOpen()) {
            throw BusinessRuleException::because('accounting.collections.errors.closed');
        }

        if (! $due->isOpen()) {
            throw BusinessRuleException::because('accounting.collections.errors.nothing_pending');
        }

        if (bccomp(number_format((float) $payment['amount'], 2, '.', ''), $due->balance(), 2) > 0) {
            throw BusinessRuleException::because('accounting.collections.errors.too_much', ['amount' => money($due->balance())]);
        }

        return $this->transactions->recordIncome($this->income($payment) + [
            'income_category_id' => $collection->income_category_id,
            'household_id' => $due->household_id,
            'collection_due_id' => $due->id,
            'description' => $collection->name,
        ]);
    }

    /** @return array<string, mixed> */
    private function income(array $payment): array
    {
        return [
            'amount' => $payment['amount'],
            'transaction_date' => $payment['transaction_date'],
            'payment_method' => $payment['payment_method'],
            'financial_account_id' => (int) $payment['financial_account_id'],
            'reference_no' => ($payment['reference_no'] ?? '') ?: null,
        ];
    }
}
