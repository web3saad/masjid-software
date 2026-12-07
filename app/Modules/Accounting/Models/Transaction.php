<?php

namespace App\Modules\Accounting\Models;

use App\Core\Audit\Auditable;
use App\Core\Files\File;
use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Core\Workflow\ApprovalRecord;
use App\Models\User;
use App\Modules\Accounting\Enums\PaymentMethod;
use App\Modules\Accounting\Enums\TransactionStatus;
use App\Modules\Accounting\Enums\TransactionType;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use App\Modules\Welfare\Models\WelfarePayment;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use LogicException;

/**
 * Transaction header. Once posted it is immutable; corrections are reversals.
 * Writes go through TransactionService (Phase 3).
 */
#[Table('transactions')]
#[Fillable([
    'voucher_no', 'financial_year_id', 'type', 'status', 'transaction_date', 'amount', 'financial_account_id',
    'to_account_id', 'fund_id', 'to_fund_id', 'income_category_id', 'expense_category_id', 'payment_method',
    'reference_no', 'household_id', 'collection_due_id', 'resident_id', 'party_name', 'description', 'reverses_id', 'reversal_reason',
    'submitted_at', 'posted_at', 'approved_by', 'approved_at', 'rejected_by', 'rejected_at', 'rejection_reason',
])]
class Transaction extends Model
{
    use Auditable, BelongsToMasjid, TracksUsers;

    protected static function booted(): void
    {
        // Guard of last resort: a posted transaction may only change status to "reversed".
        static::updating(function (Transaction $transaction): void {
            $original = TransactionStatus::tryFrom((string) $transaction->getRawOriginal('status'));

            if ($original === TransactionStatus::Posted) {
                $dirty = array_keys($transaction->getDirty());
                $allowed = ['status', 'updated_by', 'updated_at'];

                if (array_diff($dirty, $allowed) !== [] || $transaction->status !== TransactionStatus::Reversed) {
                    throw new LogicException('Posted transactions are immutable. Record a reversal instead.');
                }
            }
        });

        static::deleting(function (Transaction $transaction): void {
            if ($transaction->status !== TransactionStatus::Draft) {
                throw new LogicException('Only draft transactions can be discarded.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'status' => TransactionStatus::class,
            'payment_method' => PaymentMethod::class,
            'transaction_date' => 'date',
            'amount' => 'decimal:2',
            'submitted_at' => 'datetime',
            'posted_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    // ------------------------------------------------------------ Relationships

    public function financialYear(): BelongsTo
    {
        return $this->belongsTo(FinancialYear::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'to_account_id');
    }

    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class);
    }

    public function toFund(): BelongsTo
    {
        return $this->belongsTo(Fund::class, 'to_fund_id');
    }

    public function incomeCategory(): BelongsTo
    {
        return $this->belongsTo(IncomeCategory::class);
    }

    public function expenseCategory(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class);
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function collectionDue(): BelongsTo
    {
        return $this->belongsTo(CollectionDue::class);
    }

    public function contributionAllocations(): HasMany
    {
        return $this->hasMany(ContributionAllocation::class);
    }

    /** The original transaction this one reverses. */
    public function reverses(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'reverses_id');
    }

    /** The reversal that cancelled this transaction, if any. */
    public function reversal(): HasOne
    {
        return $this->hasOne(Transaction::class, 'reverses_id');
    }

    public function welfarePayment(): HasOne
    {
        return $this->hasOne(WelfarePayment::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(File::class, 'fileable');
    }

    public function approvals(): MorphMany
    {
        return $this->morphMany(ApprovalRecord::class, 'approvable');
    }

    // ------------------------------------------------------------------ Scopes

    public function scopePosted(Builder $query): void
    {
        $query->where('status', TransactionStatus::Posted);
    }

    public function scopePendingApproval(Builder $query): void
    {
        $query->where('status', TransactionStatus::PendingApproval);
    }

    public function scopeOfType(Builder $query, TransactionType $type): void
    {
        $query->where('type', $type);
    }

    /** Category name for display (income or expense). */
    public function categoryName(): ?string
    {
        return $this->incomeCategory?->name ?? $this->expenseCategory?->name;
    }
}
