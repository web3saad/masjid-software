<?php

namespace App\Modules\Jamaat\Queries;

use App\Core\Audit\AuditLog;
use App\Modules\Accounting\Enums\TransactionStatus;
use App\Modules\Accounting\Enums\TransactionType;
use App\Modules\Accounting\Models\Fund;
use App\Modules\Accounting\Models\LedgerEntry;
use App\Modules\Accounting\Models\Transaction;
use App\Modules\Community\Enums\HouseholdStatus;
use App\Modules\Community\Enums\ResidentStatus;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use App\Modules\Events\Models\Event;
use App\Modules\Marriage\Models\MarriageApplication;
use App\Modules\Welfare\Models\WelfareRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Every figure on the Jamaat dashboard, read from live records.
 */
final class DashboardQuery
{
    public function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
    ) {}

    /**
     * @return array<string, int|string>
     */
    public function stats(): array
    {
        $households = Household::query()
            ->where('status', '!=', HouseholdStatus::Archived)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COALESCE(SUM(status = ?), 0) AS active', [HouseholdStatus::Active->value])
            ->toBase()->first();

        $living = [ResidentStatus::Active->value, ResidentStatus::Inactive->value, ResidentStatus::Relocated->value];

        $residents = Resident::query()->members()
            ->selectRaw('COALESCE(SUM(status IN (?, ?, ?)), 0) AS total', $living)
            ->selectRaw('COALESCE(SUM(status = ? AND gender = ?), 0) AS male', [ResidentStatus::Active->value, 'male'])
            ->selectRaw('COALESCE(SUM(status = ? AND gender = ?), 0) AS female', [ResidentStatus::Active->value, 'female'])
            ->toBase()->first();

        $familyMembers = Resident::query()->members()
            ->whereIn('status', [ResidentStatus::Active, ResidentStatus::Inactive])
            ->whereHas('household', fn ($q) => $q->where('status', HouseholdStatus::Active))
            ->count();

        $flows = Transaction::query()
            ->where('status', TransactionStatus::Posted)
            ->whereBetween('transaction_date', [$this->from->toDateString(), $this->to->toDateString()])
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN amount END), 0) AS income', [TransactionType::Income->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN amount END), 0) AS expense', [TransactionType::Expense->value])
            ->toBase()->first();

        return [
            'households' => (int) $households->total,
            'active_households' => (int) $households->active,
            'residents' => (int) $residents->total,
            'male' => (int) $residents->male,
            'female' => (int) $residents->female,
            'family_members' => $familyMembers,
            'new_registrations' => Resident::query()->members()
                ->whereBetween('registration_date', [$this->from->toDateString(), $this->to->toDateString()])
                ->count(),
            'pending_applications' => MarriageApplication::query()->awaitingDecision()->count()
                + WelfareRequest::query()->awaitingDecision()->count(),
            'pending_approvals' => Transaction::query()->pendingApproval()->count(),
            'income' => (string) $flows->income,
            'expense' => (string) $flows->expense,
            'balance' => (string) (LedgerEntry::query()->sum('amount') ?? 0),
        ];
    }

    /** Active funds with their current balance (General, Zakat and restricted funds stay separate). */
    public function fundBalances(): Collection
    {
        return Fund::query()
            ->where('is_active', true)
            ->withSum('ledgerEntries as balance', 'amount')
            ->orderBy('id')
            ->get();
    }

    /**
     * Income vs expense for the 12 months ending with the selected period.
     *
     * @return array{labels: list<string>, income: list<float>, expense: list<float>}
     */
    public function monthlySeries(): array
    {
        $end = $this->to->endOfMonth();
        $start = $end->subMonthsNoOverflow(11)->startOfMonth();

        $rows = Transaction::query()
            ->where('status', TransactionStatus::Posted)
            ->whereIn('type', [TransactionType::Income, TransactionType::Expense])
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw("DATE_FORMAT(transaction_date, '%Y-%m') AS ym, type, SUM(amount) AS total")
            ->groupBy('ym', 'type')
            ->toBase()->get();

        $series = ['labels' => [], 'income' => [], 'expense' => []];

        for ($month = $start; $month->lte($end); $month = $month->addMonthNoOverflow()) {
            $key = $month->format('Y-m');
            $series['labels'][] = $month->translatedFormat('M y');
            $series['income'][] = (float) ($rows->first(fn ($r) => $r->ym === $key && $r->type === 'income')->total ?? 0);
            $series['expense'][] = (float) ($rows->first(fn ($r) => $r->ym === $key && $r->type === 'expense')->total ?? 0);
        }

        return $series;
    }

    /**
     * Income vs expense per financial year (last 5 years that have postings).
     *
     * @return array{labels: list<string>, income: list<float>, expense: list<float>}
     */
    public function yearlySeries(): array
    {
        $rows = DB::table('transactions')->where('transactions.masjid_id', tenant_id())
            ->join('financial_years', 'financial_years.id', '=', 'transactions.financial_year_id')
            ->where('transactions.status', TransactionStatus::Posted->value)
            ->whereIn('transactions.type', [TransactionType::Income->value, TransactionType::Expense->value])
            ->groupBy('financial_years.label', 'financial_years.starts_on', 'transactions.type')
            ->orderBy('financial_years.starts_on')
            ->get(['financial_years.label', 'financial_years.starts_on', 'transactions.type', DB::raw('SUM(transactions.amount) AS total')]);

        $labels = $rows->pluck('label')->unique()->values()->take(-5)->values();

        return [
            'labels' => $labels->all(),
            'income' => $labels->map(fn ($l) => (float) ($rows->first(fn ($r) => $r->label === $l && $r->type === 'income')->total ?? 0))->all(),
            'expense' => $labels->map(fn ($l) => (float) ($rows->first(fn ($r) => $r->label === $l && $r->type === 'expense')->total ?? 0))->all(),
        ];
    }

    public function recentTransactions(int $limit = 6): Collection
    {
        return Transaction::query()
            ->with(['incomeCategory', 'expenseCategory', 'fund'])
            ->whereIn('status', [TransactionStatus::Posted, TransactionStatus::PendingApproval])
            ->latest('transaction_date')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function recentResidents(int $limit = 6): Collection
    {
        return Resident::query()->members()
            ->with('household')
            ->latest('registration_date')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function upcomingEvents(int $limit = 5): Collection
    {
        return Event::query()->upcoming()->limit($limit)->get();
    }

    public function recentActivity(int $limit = 8): Collection
    {
        return AuditLog::query()->with('user')->latest('id')->limit($limit)->get();
    }
}
