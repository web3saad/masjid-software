<?php

namespace App\Modules\Accounting\Services;

use App\Core\Audit\AuditLogger;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Accounting\Enums\DueStatus;
use App\Modules\Accounting\Models\ContributionAllocation;
use App\Modules\Accounting\Models\ContributionDue;
use App\Modules\Accounting\Models\Transaction;
use App\Modules\Community\Enums\HouseholdStatus;
use App\Modules\Community\Models\Household;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Monthly contribution dues and which payment settled which month. */
class ContributionDueService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** Creates the dues for one month for every active household with a contribution. Idempotent. */
    public function generate(CarbonImmutable $month): int
    {
        $period = $month->startOfMonth()->toDateString();
        $created = 0;

        Household::query()
            ->where('status', HouseholdStatus::Active)
            ->where('monthly_contribution', '>', 0)
            ->whereDoesntHave('contributionDues', fn ($q) => $q->whereDate('period', $period))
            ->chunkById(200, function ($households) use ($period, &$created): void {
                foreach ($households as $household) {
                    ContributionDue::create([
                        'household_id' => $household->id,
                        'period' => $period,
                        'amount_due' => $household->monthly_contribution,
                        'amount_paid' => 0,
                        'status' => DueStatus::Due,
                    ]);
                    $created++;
                }
            });

        return $created;
    }

    /** Applies a posted contribution payment to the household's oldest open dues. */
    public function allocate(Transaction $transaction): void
    {
        if (! $transaction->household_id) {
            return;
        }

        $remaining = (string) $transaction->amount;

        $dues = ContributionDue::query()
            ->where('household_id', $transaction->household_id)
            ->whereIn('status', [DueStatus::Due, DueStatus::Partial])
            ->orderBy('period')
            ->lockForUpdate()
            ->get();

        foreach ($dues as $due) {
            if (bccomp($remaining, '0', 2) <= 0) {
                break;
            }

            $open = bcsub((string) $due->amount_due, (string) $due->amount_paid, 2);
            $take = bccomp($remaining, $open, 2) >= 0 ? $open : $remaining;

            ContributionAllocation::create(['contribution_due_id' => $due->id, 'transaction_id' => $transaction->id, 'amount' => $take]);
            $this->applyPaid($due, bcadd((string) $due->amount_paid, $take, 2));
            $remaining = bcsub($remaining, $take, 2);
        }
    }

    /** Undo the allocations of a reversed payment. */
    public function deallocate(Transaction $original): void
    {
        foreach ($original->contributionAllocations()->with('due')->get() as $allocation) {
            $due = $allocation->due;
            $this->applyPaid($due, bcsub((string) $due->amount_paid, (string) $allocation->amount, 2));
        }
    }

    public function waive(ContributionDue $due, string $reason): void
    {
        if ($due->status === DueStatus::Paid) {
            throw BusinessRuleException::because('accounting.errors.due_paid');
        }

        $due->update(['status' => DueStatus::Waived, 'waived_by' => Auth::id(), 'waived_reason' => $reason]);
        $this->audit->record('waived', $due, null, null, $reason);
    }

    private function applyPaid(ContributionDue $due, string $paid): void
    {
        $status = match (true) {
            bccomp($paid, (string) $due->amount_due, 2) >= 0 => DueStatus::Paid,
            bccomp($paid, '0', 2) > 0 => DueStatus::Partial,
            default => DueStatus::Due,
        };

        $due->update(['amount_paid' => $paid, 'status' => $due->status === DueStatus::Waived ? DueStatus::Waived : $status]);
    }

    /** Open (unpaid) amount for a household. */
    public function outstanding(int $householdId): string
    {
        return (string) (ContributionDue::query()
            ->where('household_id', $householdId)
            ->whereIn('status', [DueStatus::Due, DueStatus::Partial])
            ->sum(DB::raw('amount_due - amount_paid')) ?? '0');
    }
}
