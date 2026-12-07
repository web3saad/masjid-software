<?php

namespace App\Modules\Accounting\Livewire\Transactions;

use App\Core\Export\CsvExport;
use App\Core\Support\Period;
use App\Modules\Accounting\Enums\TransactionStatus;
use App\Modules\Accounting\Enums\TransactionType;
use App\Modules\Accounting\Livewire\Concerns\AccountingOptions;
use App\Modules\Accounting\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use AccountingOptions, WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $fund = '';

    #[Url(except: '')]
    public string $account = '';

    #[Url(except: 'this_financial_year')]
    public string $period = 'this_financial_year';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public function mount(): void
    {
        Gate::authorize('accounts.view');
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'type', 'status', 'fund', 'account', 'period', 'from', 'to');
        $this->resetPage();
    }

    #[Computed]
    public function filterOptions(): array
    {
        return ['funds' => $this->fundOptions(false), 'accounts' => $this->accountOptions(false)];
    }

    private function query(): Builder
    {
        [$from, $to] = Period::range($this->period, $this->from, $this->to);
        $term = trim($this->search);

        return Transaction::query()
            ->with(['incomeCategory', 'expenseCategory', 'fund', 'account', 'household:id,code'])
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
            ->when($term !== '', function (Builder $query) use ($term) {
                $like = '%'.addcslashes($term, '\\%_').'%';
                $query->where(fn ($q) => $q->where('voucher_no', 'like', $like)
                    ->orWhere('party_name', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('reference_no', 'like', $like)
                    ->orWhereHas('household', fn ($h) => $h->where('code', 'like', $like)));
            })
            ->when(TransactionType::tryFrom($this->type), fn ($q, $t) => $q->where('type', $t))
            ->when(TransactionStatus::tryFrom($this->status), fn ($q, $s) => $q->where('status', $s))
            ->when($this->fund !== '', fn ($q) => $q->where(fn ($w) => $w->where('fund_id', (int) $this->fund)->orWhere('to_fund_id', (int) $this->fund)))
            ->when($this->account !== '', fn ($q) => $q->where(fn ($w) => $w->where('financial_account_id', (int) $this->account)->orWhere('to_account_id', (int) $this->account)));
    }

    #[Computed]
    public function transactions(): LengthAwarePaginator
    {
        return $this->query()->latest('transaction_date')->latest('id')->paginate(30);
    }

    #[Computed]
    public function totals(): array
    {
        $row = $this->query()->where('status', TransactionStatus::Posted)
            ->reorder()
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN amount END), 0) AS income', [TransactionType::Income->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN amount END), 0) AS expense', [TransactionType::Expense->value])
            ->toBase()->first();

        return ['income' => (string) $row->income, 'expense' => (string) $row->expense];
    }

    public function export()
    {
        Gate::authorize('accounts.view');

        $rows = $this->query()->orderBy('transaction_date')->orderBy('id')->lazy(500)->map(fn (Transaction $t) => [
            $t->transaction_date, $t->voucher_no, $t->type, $t->status, $t->categoryName(), $t->fund?->name, $t->account?->name,
            $t->payment_method, $t->reference_no, $t->household?->code, $t->party_name, $t->description,
            $t->type === TransactionType::Expense ? '-'.$t->amount : $t->amount,
        ]);

        return CsvExport::download('transactions', [
            __('common.labels.date'), __('accounting.fields.voucher_no'), __('common.labels.type'), __('common.labels.status'),
            __('common.labels.category'), __('accounting.fields.fund'), __('accounting.fields.account'), __('accounting.fields.payment_method'),
            __('accounting.fields.reference_no'), __('residents.fields.household'), __('accounting.fields.party'), __('common.labels.description'),
            __('common.labels.amount'),
        ], $rows);
    }

    public function render()
    {
        return view('accounting.transactions.index')->title(__('accounting.transactions.title'));
    }
}
