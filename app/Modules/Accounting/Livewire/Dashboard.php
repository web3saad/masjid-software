<?php

namespace App\Modules\Accounting\Livewire;

use App\Modules\Accounting\Enums\DueStatus;
use App\Modules\Accounting\Enums\TransactionStatus;
use App\Modules\Accounting\Enums\TransactionType;
use App\Modules\Accounting\Models\ContributionDue;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Modules\Accounting\Models\Fund;
use App\Modules\Accounting\Models\Transaction;
use App\Modules\Accounting\Services\LedgerQuery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Dashboard extends Component
{
    public function mount(): void
    {
        Gate::authorize('accounts.view');
    }

    #[Computed]
    public function data(): array
    {
        $matrix = app(LedgerQuery::class)->matrix();
        $accounts = FinancialAccount::query()->orderBy('id')->get();
        $funds = Fund::query()->orderBy('id')->get();

        $month = Transaction::query()->posted()
            ->whereBetween('transaction_date', [now()->startOfMonth()->toDateString(), now()->toDateString()])
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN amount END), 0) AS income', [TransactionType::Income->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN amount END), 0) AS expense', [TransactionType::Expense->value])
            ->toBase()->first();

        $byCategory = Transaction::query()->posted()->where('type', TransactionType::Expense)
            ->whereBetween('transaction_date', [now()->startOfMonth()->subMonths(11)->toDateString(), now()->toDateString()])
            ->join('expense_categories', 'expense_categories.id', '=', 'transactions.expense_category_id')
            ->groupBy('transactions.expense_category_id')
            ->orderByDesc(DB::raw('SUM(transactions.amount)'))
            ->limit(6)
            ->get(['transactions.expense_category_id', DB::raw('SUM(transactions.amount) AS total')]);

        return [
            'accounts' => $accounts,
            'funds' => $funds,
            'matrix' => $matrix,
            'income' => (string) $month->income,
            'expense' => (string) $month->expense,
            'pending' => Transaction::query()->where('status', TransactionStatus::PendingApproval)->count(),
            'outstanding' => (string) (ContributionDue::query()->whereIn('status', [DueStatus::Due, DueStatus::Partial])->sum(DB::raw('amount_due - amount_paid')) ?? 0),
            'expenseByCategory' => $byCategory,
        ];
    }

    public function render()
    {
        return view('accounting.dashboard')->title(__('accounting.title'));
    }
}
