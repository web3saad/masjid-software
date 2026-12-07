<?php

namespace App\Modules\Accounting\Models;

use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Accounting\Enums\FundType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/** General, Zakat or a restricted fund. Kept strictly separate in the ledger. */
#[Table('funds')]
#[Fillable(['code', 'name', 'type', 'description', 'is_active'])]
class Fund extends Model
{
    use BelongsToMasjid, HasTranslations, TracksUsers;

    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'type' => FundType::class,
            'is_active' => 'boolean',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function incomeCategories(): HasMany
    {
        return $this->hasMany(IncomeCategory::class, 'default_fund_id');
    }

    /** Expense categories this fund may pay (only consulted for Zakat / restricted funds). */
    public function payableCategories(): BelongsToMany
    {
        return $this->belongsToMany(ExpenseCategory::class, 'fund_expense_categories');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
