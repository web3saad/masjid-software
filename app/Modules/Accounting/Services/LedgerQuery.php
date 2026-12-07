<?php

namespace App\Modules\Accounting\Services;

use App\Modules\Accounting\Models\LedgerEntry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Balances are always computed from ledger_entries; nothing is stored. */
class LedgerQuery
{
    public function balance(int $accountId, int $fundId): string
    {
        return bcadd((string) (LedgerEntry::query()
            ->where('financial_account_id', $accountId)
            ->where('fund_id', $fundId)
            ->sum('amount') ?: '0'), '0', 2);
    }

    public function fundBalance(int $fundId): string
    {
        return bcadd((string) (LedgerEntry::query()->where('fund_id', $fundId)->sum('amount') ?: '0'), '0', 2);
    }

    /**
     * Balance of every (account, fund) pair that has entries.
     *
     * @return Collection<int, object{financial_account_id: int, fund_id: int, balance: string}>
     */
    public function matrix(?string $asOf = null): Collection
    {
        return DB::table('ledger_entries')->where('masjid_id', tenant_id())
            ->when($asOf, fn ($q) => $q->where('entry_date', '<=', $asOf))
            ->groupBy('financial_account_id', 'fund_id')
            ->get(['financial_account_id', 'fund_id', DB::raw('SUM(amount) AS balance')]);
    }

    public function openingBalance(?int $accountId, ?int $fundId, string $before): string
    {
        return bcadd((string) (LedgerEntry::query()
            ->when($accountId, fn ($q) => $q->where('financial_account_id', $accountId))
            ->when($fundId, fn ($q) => $q->where('fund_id', $fundId))
            ->where('entry_date', '<', $before)
            ->sum('amount') ?: '0'), '0', 2);
    }
}
