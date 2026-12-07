<?php

namespace App\Modules\Accounting\Services;

use App\Core\Audit\AuditLogger;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Core\Support\Period;
use App\Modules\Accounting\Enums\FinancialYearStatus;
use App\Modules\Accounting\Enums\TransactionStatus;
use App\Modules\Accounting\Models\FinancialYear;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;

class FinancialYearService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** The financial year containing the date, created on first use (label "2026-27"). */
    public function forDate(string|\DateTimeInterface $date): FinancialYear
    {
        $date = CarbonImmutable::parse($date);

        if ($year = FinancialYear::forDate($date)) {
            return $year;
        }

        [$start, $end] = Period::financialYear($date);
        $label = $start->format('Y').'-'.$end->format('y');

        try {
            return FinancialYear::create([
                'label' => $label,
                'starts_on' => $start->toDateString(),
                'ends_on' => $end->toDateString(),
                'status' => FinancialYearStatus::Open,
            ]);
        } catch (UniqueConstraintViolationException) {
            return FinancialYear::where('label', $label)->firstOrFail();
        }
    }

    /** The open year for a posting date, or a clear error. */
    public function openFor(string|\DateTimeInterface $date): FinancialYear
    {
        $year = $this->forDate($date);

        if (! $year->isOpen()) {
            throw BusinessRuleException::because('accounting.errors.year_closed', ['year' => $year->label]);
        }

        return $year;
    }

    public function close(FinancialYear $year): void
    {
        if (! $year->isOpen()) {
            return;
        }

        if ($year->transactions()->where('status', TransactionStatus::PendingApproval)->exists()) {
            throw BusinessRuleException::because('accounting.errors.year_has_pending');
        }

        $year->update(['status' => FinancialYearStatus::Closed, 'closed_by' => Auth::id(), 'closed_at' => now()]);
        $this->audit->record('closed', $year);
    }

    public function reopen(FinancialYear $year, string $reason): void
    {
        $year->update(['status' => FinancialYearStatus::Open, 'closed_by' => null, 'closed_at' => null]);
        $this->audit->record('reopened', $year, null, null, $reason);
    }
}
