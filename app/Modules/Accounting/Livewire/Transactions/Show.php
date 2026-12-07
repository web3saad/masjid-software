<?php

namespace App\Modules\Accounting\Livewire\Transactions;

use App\Core\Files\File;
use App\Core\Files\FileStorage;
use App\Core\Livewire\Concerns\ConfirmsPasswords;
use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Accounting\Enums\TransactionStatus;
use App\Modules\Accounting\Models\Transaction;
use App\Modules\Accounting\Services\TransactionService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Show extends Component
{
    use ConfirmsPasswords, HasToasts, WithFileUploads;

    #[Locked]
    public int $transactionId;

    public bool $showReject = false;

    public string $rejectReason = '';

    public bool $showReverse = false;

    public string $reverseReason = '';

    public $attachment = null;

    public function mount(Transaction $transaction): void
    {
        Gate::authorize('accounts.view');
        $this->transactionId = $transaction->id;
    }

    #[Computed]
    public function transaction(): Transaction
    {
        return Transaction::with([
            'incomeCategory', 'expenseCategory', 'fund', 'toFund', 'account', 'toAccount', 'household.head', 'resident',
            'financialYear', 'approver', 'creator', 'reverses', 'reversal', 'ledgerEntries.account', 'ledgerEntries.fund',
            'contributionAllocations.due', 'welfarePayment.request', 'approvals.actor',
        ])->findOrFail($this->transactionId);
    }

    #[Computed]
    public function attachments()
    {
        return $this->transaction->attachments()->latest()->get();
    }

    #[Computed]
    public function canApprove(): bool
    {
        return $this->transaction->status === TransactionStatus::PendingApproval
            && app(TransactionService::class)->mayApprove($this->transaction, auth()->user());
    }

    public function approve(TransactionService $service): void
    {
        Gate::authorize('accounts.approve');

        if (! $this->ensurePasswordConfirmed()) {
            return;
        }

        try {
            $service->approve($this->transaction, auth()->user());
            $this->refreshTransaction();
            $this->toast(__('accounting.messages.approved', ['no' => $this->transaction->voucher_no]));
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');
        }
    }

    public function reject(TransactionService $service): void
    {
        Gate::authorize('accounts.approve');
        $this->validate(['rejectReason' => ['required', 'string', 'min:3', 'max:500']], [], ['rejectReason' => __('common.labels.reason')]);

        try {
            $service->reject($this->transaction, auth()->user(), $this->rejectReason);
            $this->showReject = false;
            $this->refreshTransaction();
            $this->toast(__('accounting.messages.rejected'));
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');
        }
    }

    public function reverse(TransactionService $service)
    {
        Gate::authorize('accounts.reverse');
        $this->validate(['reverseReason' => ['required', 'string', 'min:5', 'max:500']], [], ['reverseReason' => __('common.labels.reason')]);

        if (! $this->ensurePasswordConfirmed()) {
            return null;
        }

        try {
            $reversal = $service->reverse($this->transaction, $this->reverseReason);
            $this->flashToast(__('accounting.messages.reversed', ['no' => $reversal->voucher_no]));

            return $this->redirectRoute('jamaat.accounts.transactions.show', $reversal, navigate: true);
        } catch (BusinessRuleException $e) {
            $this->showReverse = false;
            $this->toast($e->getMessage(), 'danger');

            return null;
        }
    }

    public function uploadAttachment(FileStorage $files): void
    {
        Gate::authorize('accounts.record');
        $this->validate(['attachment' => ['required', 'file', 'mimes:'.FileStorage::DOCUMENT_MIMES, 'max:10240']], [], ['attachment' => __('accounting.fields.attachment')]);

        $files->store($this->attachment, $this->transaction, 'attachments', 'bill');
        $this->reset('attachment');
        unset($this->attachments);
        $this->toast(__('accounting.messages.attachment_added'));
    }

    public function deleteAttachment(int $fileId, FileStorage $files): void
    {
        Gate::authorize('accounts.record');
        $files->delete(File::query()->whereMorphedTo('fileable', $this->transaction)->findOrFail($fileId));
        unset($this->attachments);
    }

    private function refreshTransaction(): void
    {
        unset($this->transaction, $this->canApprove);
    }

    public function render()
    {
        return view('accounting.transactions.show')->title($this->transaction->voucher_no ?? __('accounting.transactions.pending_title'));
    }
}
