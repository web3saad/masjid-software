<?php

namespace App\Modules\Reports\Jamaat;

use App\Core\Reports\Report;
use App\Models\User;
use App\Modules\Accounting\Enums\TransactionStatus;
use App\Modules\Accounting\Enums\TransactionType;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\IncomeCategory;
use Illuminate\Support\Facades\DB;

/** Income and expense totals per category for the period. */
class CategoryWiseReport extends Report
{
    public function key(): string
    {
        return 'category-wise';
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
        return $this->dateRange();
    }

    public function columns(): array
    {
        return [__('reports.filters.type'), __('common.labels.category'), __('reports.columns.count'), __('common.labels.amount')];
    }

    public function numericColumns(): array
    {
        return [2, 3];
    }

    public function rows(array $filters, User $user): array
    {
        $base = fn (string $type, string $col) => DB::table('transactions')->where('masjid_id', tenant_id())
            ->where('status', TransactionStatus::Posted->value)->where('type', $type)
            ->whereBetween('transaction_date', [$filters['from'], $filters['to']])
            ->selectRaw("$col AS category_id, COUNT(*) AS n, SUM(amount) AS total")->groupBy($col)->get();

        $rows = [];
        $income = IncomeCategory::query()->get()->keyBy('id');
        $expense = ExpenseCategory::query()->get()->keyBy('id');

        foreach ($base('income', 'income_category_id') as $r) {
            $rows[] = [TransactionType::Income->label(), $income->get($r->category_id)?->name, (int) $r->n, money($r->total, false)];
        }

        foreach ($base('expense', 'expense_category_id') as $r) {
            $rows[] = [TransactionType::Expense->label(), $expense->get($r->category_id)?->name, (int) $r->n, money($r->total, false)];
        }

        return $rows;
    }
}
