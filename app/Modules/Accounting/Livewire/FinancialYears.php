<?php

namespace App\Modules\Accounting\Livewire;

use App\Core\Livewire\Concerns\ConfirmsPasswords;
use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Accounting\Enums\TransactionStatus;
use App\Modules\Accounting\Enums\TransactionType;
use App\Modules\Accounting\Models\FinancialYear;
use App\Modules\Accounting\Services\FinancialYearService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

class FinancialYears extends Component
{
    use ConfirmsPasswords, HasToasts;

    public function mount(FinancialYearService $years): void
    {
        Gate::authorize('accounts.close_year');
        $years->forDate(now());
    }

    #[Computed]
    public function years()
    {
        return FinancialYear::query()
            ->withCount(['transactions as posted_count' => fn ($q) => $q->where('status', TransactionStatus::Posted)])
            ->withCount(['transactions as pending_count' => fn ($q) => $q->where('status', TransactionStatus::PendingApproval)])
            ->withSum(['transactions as income' => fn ($q) => $q->where('status', TransactionStatus::Posted)->where('type', TransactionType::Income)], 'amount')
            ->withSum(['transactions as expense' => fn ($q) => $q->where('status', TransactionStatus::Posted)->where('type', TransactionType::Expense)], 'amount')
            ->with('creator:id,name')
            ->orderByDesc('starts_on')
            ->get();
    }

    public function close(int $id, FinancialYearService $service): void
    {
        Gate::authorize('accounts.close_year');

        if (! $this->ensurePasswordConfirmed()) {
            return;
        }

        try {
            $service->close(FinancialYear::findOrFail($id));
            $this->toast(__('accounting.years.closed'));
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');
        }

        unset($this->years);
    }

    public function reopen(int $id, FinancialYearService $service): void
    {
        Gate::authorize('accounts.close_year');

        if (! $this->ensurePasswordConfirmed()) {
            return;
        }

        $service->reopen(FinancialYear::findOrFail($id), 'Reopened from the financial years screen');
        unset($this->years);
        $this->toast(__('accounting.years.reopened'));
    }

    public function render()
    {
        return view('accounting.years')->title(__('accounting.years.title'));
    }
}
