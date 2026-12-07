<?php

namespace App\Modules\Accounting\Models;

use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Accounting\Enums\AccountType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Where money physically is: a cash box or a bank account. */
#[Table('financial_accounts')]
#[Fillable(['name', 'type', 'bank_name', 'account_number_last4', 'ifsc', 'is_active', 'notes'])]
class FinancialAccount extends Model
{
    use BelongsToMasjid, TracksUsers;

    protected function casts(): array
    {
        return [
            'type' => AccountType::class,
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
}
