<?php

namespace App\Modules\Accounting\Services;

use App\Core\Audit\AuditLogger;
use App\Core\Notifications\Notifier;
use App\Core\Sequences\SequenceGenerator;
use App\Core\Settings\Settings;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Core\Workflow\ApprovalRecord;
use App\Models\User;
use App\Modules\Accounting\Enums\FundType;
use App\Modules\Accounting\Enums\TransactionStatus;
use App\Modules\Accounting\Enums\TransactionType;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Modules\Accounting\Models\Fund;
use App\Modules\Accounting\Models\IncomeCategory;
use App\Modules\Accounting\Models\LedgerEntry;
use App\Modules\Accounting\Models\Transaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Every money movement goes through here (docs/architecture/02 §C posting rules).
 *
 * Invariants: posted rows never change; reversals net to zero; Zakat and restricted
 * funds only pay their listed categories; no (account, fund) balance goes below zero;
 * voucher numbers have no gaps (taken inside the posting transaction).
 */
class TransactionService
{
    private const PREFIX = [
        'income' => 'RCP',
        'expense' => 'VCH',
        'account_transfer' => 'TRF',
        'fund_transfer' => 'TRF',
        'opening_balance' => 'OPN',
        'reversal' => 'REV',
    ];

    public function __construct(
        private readonly FinancialYearService $years,
        private readonly LedgerQuery $ledger,
        private readonly SequenceGenerator $sequences,
        private readonly ContributionDueService $dues,
        private readonly CollectionService $collections,
        private readonly AuditLogger $audit,
        private readonly Settings $settings,
    ) {}

    /**
     * Income is posted at once: the money has been received and a receipt is issued.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordIncome(array $data): Transaction
    {
        $category = IncomeCategory::findOrFail($data['income_category_id']);
        $data['fund_id'] ??= $category->default_fund_id;

        return DB::transaction(function () use ($data): Transaction {
            $transaction = $this->draft(TransactionType::Income, $data);

            return $this->post($transaction);
        });
    }

    /**
     * Expenses whose category requires approval wait in the approval queue;
     * other expenses post at once.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordExpense(array $data, bool $forcePost = false): Transaction
    {
        $category = ExpenseCategory::findOrFail($data['expense_category_id']);
        $this->assertFundMayPay(Fund::findOrFail($data['fund_id']), $category);

        return DB::transaction(function () use ($data, $category, $forcePost): Transaction {
            $transaction = $this->draft(TransactionType::Expense, $data);

            if ($category->requires_approval && ! $forcePost) {
                // Check the balance now so obviously impossible requests are refused early;
                // it is checked again at approval time.
                $this->assertSufficient($transaction->financial_account_id, $transaction->fund_id, (string) $transaction->amount);

                return $this->submit($transaction);
            }

            return $this->post($transaction);
        });
    }

    /**
     * @param  array<string, mixed>  $data  financial_account_id, to_account_id, fund_id, amount, transaction_date, description
     */
    public function recordAccountTransfer(array $data): Transaction
    {
        if ((int) $data['financial_account_id'] === (int) $data['to_account_id']) {
            throw BusinessRuleException::because('accounting.errors.same_account');
        }

        return DB::transaction(fn () => $this->post($this->draft(TransactionType::AccountTransfer, $data + ['payment_method' => 'bank_transfer'])));
    }

    /**
     * Moves money between funds inside one account. Always needs approval.
     *
     * @param  array<string, mixed>  $data  financial_account_id, fund_id, to_fund_id, amount, transaction_date, description
     */
    public function recordFundTransfer(array $data): Transaction
    {
        if ((int) $data['fund_id'] === (int) $data['to_fund_id']) {
            throw BusinessRuleException::because('accounting.errors.same_fund');
        }

        if (Fund::findOrFail($data['fund_id'])->type === FundType::Zakat) {
            throw BusinessRuleException::because('accounting.errors.zakat_transfer');
        }

        return DB::transaction(function () use ($data): Transaction {
            $transaction = $this->draft(TransactionType::FundTransfer, $data + ['payment_method' => 'other']);
            $this->assertSufficient($transaction->financial_account_id, $transaction->fund_id, (string) $transaction->amount);

            return $this->submit($transaction);
        });
    }

    /**
     * @param  array<string, mixed>  $data  financial_account_id, fund_id, amount, transaction_date
     */
    public function recordOpeningBalance(array $data): Transaction
    {
        return DB::transaction(fn () => $this->post($this->draft(TransactionType::OpeningBalance, $data + [
            'payment_method' => 'other',
            'description' => $data['description'] ?? __('accounting.opening_balance'),
        ])));
    }

    public function approve(Transaction $transaction, User $approver, ?string $comment = null): Transaction
    {
        return DB::transaction(function () use ($transaction, $approver, $comment): Transaction {
            $transaction = Transaction::query()->lockForUpdate()->findOrFail($transaction->id);

            if ($transaction->status !== TransactionStatus::PendingApproval) {
                throw BusinessRuleException::because('accounting.errors.not_pending');
            }

            if (! $this->mayApprove($transaction, $approver)) {
                throw BusinessRuleException::because('accounting.errors.self_approval');
            }

            $transaction->approved_by = $approver->id;
            $transaction->approved_at = now();

            return $this->post($transaction, 'approved', $comment);
        });
    }

    public function reject(Transaction $transaction, User $approver, string $reason): Transaction
    {
        return DB::transaction(function () use ($transaction, $approver, $reason): Transaction {
            $transaction = Transaction::query()->lockForUpdate()->findOrFail($transaction->id);

            if ($transaction->status !== TransactionStatus::PendingApproval) {
                throw BusinessRuleException::because('accounting.errors.not_pending');
            }

            $transaction->update([
                'status' => TransactionStatus::Rejected,
                'rejected_by' => $approver->id,
                'rejected_at' => now(),
                'rejection_reason' => $reason,
            ]);
            $this->trail($transaction, 'rejected', TransactionStatus::PendingApproval, TransactionStatus::Rejected, $reason);
            $this->audit->record('rejected', $transaction, null, null, $reason);

            return $transaction;
        });
    }

    /** Cancels a posted transaction with an exact opposite entry dated today. */
    public function reverse(Transaction $transaction, string $reason): Transaction
    {
        return DB::transaction(function () use ($transaction, $reason): Transaction {
            $original = Transaction::query()->lockForUpdate()->findOrFail($transaction->id);

            if ($original->status !== TransactionStatus::Posted || $original->type === TransactionType::Reversal) {
                throw BusinessRuleException::because('accounting.errors.cannot_reverse');
            }

            $date = now()->toDateString();
            $year = $this->years->openFor($date);

            // Reversing an expense puts money back; reversing income or a transfer takes it out again.
            foreach ($original->ledgerEntries as $entry) {
                if (bccomp((string) $entry->amount, '0', 2) > 0) {
                    $this->assertSufficient($entry->financial_account_id, $entry->fund_id, (string) $entry->amount);
                }
            }

            $reversal = Transaction::create([
                'financial_year_id' => $year->id,
                'type' => TransactionType::Reversal,
                'status' => TransactionStatus::Posted,
                'transaction_date' => $date,
                'amount' => $original->amount,
                'financial_account_id' => $original->financial_account_id,
                'to_account_id' => $original->to_account_id,
                'fund_id' => $original->fund_id,
                'to_fund_id' => $original->to_fund_id,
                'income_category_id' => $original->income_category_id,
                'expense_category_id' => $original->expense_category_id,
                'payment_method' => $original->payment_method,
                'household_id' => $original->household_id,
                'resident_id' => $original->resident_id,
                'party_name' => $original->party_name,
                'description' => __('accounting.reversal_of', ['no' => $original->voucher_no]),
                'reverses_id' => $original->id,
                'reversal_reason' => $reason,
                'posted_at' => now(),
                'voucher_no' => $this->voucherNumber(TransactionType::Reversal, $year->label),
            ]);

            foreach ($original->ledgerEntries as $entry) {
                LedgerEntry::create([
                    'transaction_id' => $reversal->id,
                    'financial_account_id' => $entry->financial_account_id,
                    'fund_id' => $entry->fund_id,
                    'entry_date' => $date,
                    'amount' => bcmul((string) $entry->amount, '-1', 2),
                ]);
            }

            $this->dues->deallocate($original);

            if ($original->collection_due_id) {
                $this->collections->unapply($original);
            }

            $original->update(['status' => TransactionStatus::Reversed]);
            $this->trail($original, 'reversed', TransactionStatus::Posted, TransactionStatus::Reversed, $reason);
            $this->audit->record('reversed', $original, null, ['reversal' => $reversal->voucher_no], $reason);

            return $reversal;
        });
    }

    /** Approvers need accounts.approve and may not approve their own entries unless settings allow it. */
    public function mayApprove(Transaction $transaction, User $user): bool
    {
        return $user->can('accounts.approve')
            && ($transaction->created_by !== $user->id || (bool) $this->settings->get('accounts.allow_self_approval'));
    }

    // ------------------------------------------------------------------ internals

    /**
     * @param  array<string, mixed>  $data
     */
    private function draft(TransactionType $type, array $data): Transaction
    {
        $amount = number_format((float) $data['amount'], 2, '.', '');

        if (bccomp($amount, '0', 2) <= 0) {
            throw BusinessRuleException::because('accounting.errors.amount_positive');
        }

        $year = $this->years->openFor($data['transaction_date']);

        foreach (array_filter([$data['financial_account_id'] ?? null, $data['to_account_id'] ?? null]) as $accountId) {
            if (! FinancialAccount::whereKey($accountId)->where('is_active', true)->exists()) {
                throw BusinessRuleException::because('accounting.errors.account_inactive');
            }
        }

        foreach (array_filter([$data['fund_id'] ?? null, $data['to_fund_id'] ?? null]) as $fundId) {
            if (! Fund::whereKey($fundId)->where('is_active', true)->exists()) {
                throw BusinessRuleException::because('accounting.errors.fund_inactive');
            }
        }

        return Transaction::create([
            'financial_year_id' => $year->id,
            'type' => $type,
            'status' => TransactionStatus::Draft,
            'transaction_date' => $data['transaction_date'],
            'amount' => $amount,
            'financial_account_id' => $data['financial_account_id'],
            'to_account_id' => $data['to_account_id'] ?? null,
            'fund_id' => $data['fund_id'],
            'to_fund_id' => $data['to_fund_id'] ?? null,
            'income_category_id' => $data['income_category_id'] ?? null,
            'expense_category_id' => $data['expense_category_id'] ?? null,
            'payment_method' => $data['payment_method'] ?? 'cash',
            'reference_no' => $data['reference_no'] ?? null,
            'household_id' => $data['household_id'] ?? null,
            'collection_due_id' => $data['collection_due_id'] ?? null,
            'resident_id' => $data['resident_id'] ?? null,
            'party_name' => $data['party_name'] ?? null,
            'description' => $data['description'] ?? '',
        ]);
    }

    private function submit(Transaction $transaction): Transaction
    {
        $transaction->update(['status' => TransactionStatus::PendingApproval, 'submitted_at' => now()]);
        $this->trail($transaction, 'submitted', TransactionStatus::Draft, TransactionStatus::PendingApproval);

        app(Notifier::class)->toPermission('accounts.approve', 'approval_needed',
            ['voucher' => (string) ($transaction->voucher_no ?? '#'.$transaction->id), 'amount' => money($transaction->amount)],
            route('jamaat.accounts.transactions.show', $transaction), except: auth()->id(), icon: 'banknote');

        return $transaction;
    }

    private function post(Transaction $transaction, string $action = 'posted', ?string $comment = null): Transaction
    {
        // Serialise postings per account so two outflows cannot both pass the balance check.
        FinancialAccount::query()->whereKey(array_filter([$transaction->financial_account_id, $transaction->to_account_id]))->lockForUpdate()->get();

        $this->years->openFor($transaction->transaction_date);

        $amount = (string) $transaction->amount;
        $date = $transaction->transaction_date->toDateString();
        $entries = match ($transaction->type) {
            TransactionType::Income, TransactionType::OpeningBalance => [
                [$transaction->financial_account_id, $transaction->fund_id, $amount],
            ],
            TransactionType::Expense => [
                [$transaction->financial_account_id, $transaction->fund_id, '-'.$amount],
            ],
            TransactionType::AccountTransfer => [
                [$transaction->financial_account_id, $transaction->fund_id, '-'.$amount],
                [$transaction->to_account_id, $transaction->fund_id, $amount],
            ],
            TransactionType::FundTransfer => [
                [$transaction->financial_account_id, $transaction->fund_id, '-'.$amount],
                [$transaction->financial_account_id, $transaction->to_fund_id, $amount],
            ],
            TransactionType::Reversal => throw new \LogicException('Reversals are created by reverse().'),
        };

        if ($transaction->type === TransactionType::Expense && $transaction->expense_category_id) {
            $this->assertFundMayPay($transaction->fund, $transaction->expenseCategory);
        }

        foreach ($entries as [$accountId, $fundId, $value]) {
            if (str_starts_with($value, '-')) {
                $this->assertSufficient($accountId, $fundId, ltrim($value, '-'));
            }
        }

        $from = $transaction->status;
        $transaction->status = TransactionStatus::Posted;
        $transaction->posted_at = now();
        $transaction->voucher_no = $this->voucherNumber($transaction->type, $transaction->financialYear->label);
        $transaction->save();

        foreach ($entries as [$accountId, $fundId, $value]) {
            LedgerEntry::create([
                'transaction_id' => $transaction->id,
                'financial_account_id' => $accountId,
                'fund_id' => $fundId,
                'entry_date' => $date,
                'amount' => $value,
            ]);
        }

        if ($transaction->type === TransactionType::Income && $transaction->collection_due_id) {
            $this->collections->apply($transaction);
        } elseif ($transaction->type === TransactionType::Income && $transaction->incomeCategory?->is_contribution) {
            $this->dues->allocate($transaction);
        }

        $this->trail($transaction, $action, $from, TransactionStatus::Posted, $comment);

        if ($action === 'approved') {
            $this->audit->record('approved', $transaction, null, ['voucher_no' => $transaction->voucher_no], $comment);
        }

        return $transaction;
    }

    private function assertFundMayPay(Fund $fund, ExpenseCategory $category): void
    {
        if ($fund->type === FundType::General) {
            return;
        }

        if (! $fund->payableCategories()->whereKey($category->id)->exists()) {
            throw BusinessRuleException::because('accounting.errors.fund_category', ['fund' => $fund->name, 'category' => $category->name]);
        }
    }

    private function assertSufficient(int $accountId, int $fundId, string $amount): void
    {
        $balance = $this->ledger->balance($accountId, $fundId);

        if (bccomp($balance, $amount, 2) < 0) {
            $account = FinancialAccount::find($accountId);
            $fund = Fund::find($fundId);

            throw BusinessRuleException::because('accounting.errors.insufficient', [
                'account' => $account?->name, 'fund' => $fund?->name, 'balance' => money($balance),
            ]);
        }
    }

    private function voucherNumber(TransactionType $type, string $yearLabel): string
    {
        $prefix = self::PREFIX[$type->value];

        return $this->sequences->next("voucher.{$prefix}.{$yearLabel}", "{$prefix}/{$yearLabel}/", 5);
    }

    private function trail(Transaction $transaction, string $action, ?TransactionStatus $from, TransactionStatus $to, ?string $comment = null): void
    {
        ApprovalRecord::create([
            'approvable_type' => $transaction->getMorphClass(),
            'approvable_id' => $transaction->id,
            'action' => $action,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'comment' => $comment,
            'acted_by' => Auth::id() ?? $transaction->created_by,
            'acted_at' => now(),
        ]);
    }
}
