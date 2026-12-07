<?php

namespace App\Modules\Accounting\Livewire\Concerns;

use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Modules\Accounting\Models\Fund;
use App\Modules\Accounting\Models\IncomeCategory;

/** Select options shared by accounting screens (active records only). */
trait AccountingOptions
{
    /** @return array<int, string> */
    protected function accountOptions(bool $activeOnly = true): array
    {
        return FinancialAccount::query()->when($activeOnly, fn ($q) => $q->where('is_active', true))->orderBy('id')->get()
            ->mapWithKeys(fn (FinancialAccount $a) => [$a->id => $a->name.' ('.$a->type->label().')'])->all();
    }

    /** @return array<int, string> */
    protected function fundOptions(bool $activeOnly = true): array
    {
        return Fund::query()->when($activeOnly, fn ($q) => $q->where('is_active', true))->orderBy('id')->get()
            ->mapWithKeys(fn (Fund $f) => [$f->id => $f->name])->all();
    }

    /** @return array<int, string> */
    protected function incomeCategoryOptions(): array
    {
        return IncomeCategory::query()->where('is_active', true)->orderBy('sort_order')->get()
            ->mapWithKeys(fn (IncomeCategory $c) => [$c->id => $c->name])->all();
    }

    /** @return array<int, string> */
    protected function expenseCategoryOptions(): array
    {
        return ExpenseCategory::query()->where('is_active', true)->orderBy('sort_order')->get()
            ->mapWithKeys(fn (ExpenseCategory $c) => [$c->id => $c->name])->all();
    }
}
