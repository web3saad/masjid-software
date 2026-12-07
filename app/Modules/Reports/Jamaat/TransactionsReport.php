<?php

namespace App\Modules\Reports\Jamaat;

use App\Core\Reports\Report;
use App\Models\User;
use App\Modules\Accounting\Enums\TransactionStatus;
use App\Modules\Accounting\Enums\TransactionType;
use App\Modules\Accounting\Models\Transaction;

/** Day book: every posted income and expense in the period, with totals. */
class TransactionsReport extends Report
{
    public function key(): string
    {
        return 'transactions';
    }

    public function group(): string
    {
        return 'jamaat';
    }

    public function permission(): string
    {
        return 'jamaat.reports';
    }

    public function filters(): array
    {
        return $this->dateRange() + [
            'type' => ['type' => 'select', 'label' => __('reports.filters.type'), 'default' => '', 'options' => [
                '' => __('reports.filters.income_and_expense'),
                'income' => TransactionType::Income->label(),
                'expense' => TransactionType::Expense->label(),
            ]],
        ];
    }

    public function columns(): array
    {
        return [__('common.labels.date'), __('accounting.fields.voucher_no'), __('common.labels.category'), __('accounting.fields.fund'),
            __('accounting.fields.account'), __('reports.columns.party'), __('reports.columns.income'), __('reports.columns.expense')];
    }

    public function numericColumns(): array
    {
        return [6, 7];
    }

    public function rows(array $filters, User $user): array
    {
        return Transaction::query()
            ->with(['incomeCategory', 'expenseCategory', 'fund', 'account', 'household:id,code'])
            ->where('status', TransactionStatus::Posted)
            ->whereIn('type', $filters['type'] !== '' ? [$filters['type']] : ['income', 'expense'])
            ->whereBetween('transaction_date', [$filters['from'], $filters['to']])
            ->orderBy('transaction_date')->orderBy('id')->get()
            ->map(fn (Transaction $t) => [
                $this->date($t->transaction_date), $t->voucher_no, $t->categoryName(), $t->fund?->name, $t->account?->name,
                $t->party_name ?? $t->household?->code,
                $t->type === TransactionType::Income ? money($t->amount, false) : '',
                $t->type === TransactionType::Expense ? money($t->amount, false) : '',
            ])->all();
    }

    public function totals(array $rows): ?array
    {
        $sum = fn (int $col) => money(array_reduce($rows, fn ($c, $r) => bcadd($c, str_replace(',', '', (string) ($r[$col] ?: '0')), 2), '0'), false);

        return [__('reports.total'), '', '', '', '', '', $sum(6), $sum(7)];
    }
}
