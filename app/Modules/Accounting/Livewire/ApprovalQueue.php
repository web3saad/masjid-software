<?php

namespace App\Modules\Accounting\Livewire;

use App\Modules\Accounting\Models\Transaction;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

class ApprovalQueue extends Component
{
    public function mount(): void
    {
        Gate::authorize('accounts.approve');
    }

    #[Computed]
    public function pending()
    {
        return Transaction::query()->pendingApproval()
            ->with(['expenseCategory', 'incomeCategory', 'fund', 'toFund', 'account', 'creator:id,name'])
            ->orderBy('submitted_at')
            ->get();
    }

    public function render()
    {
        return view('accounting.approvals')->title(__('accounting.approvals.title'));
    }
}
