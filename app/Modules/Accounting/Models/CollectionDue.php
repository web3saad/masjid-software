<?php

namespace App\Modules\Accounting\Models;

use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Accounting\Enums\DueStatus;
use App\Modules\Community\Models\Household;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** What one household owes to one collection, and how much it has paid. */
#[Table('collection_dues')]
#[Fillable(['collection_id', 'household_id', 'amount_due', 'amount_paid', 'status', 'waived_reason', 'last_reminded_at'])]
class CollectionDue extends Model
{
    use BelongsToMasjid;

    protected function casts(): array
    {
        return [
            'amount_due' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'status' => DueStatus::class,
            'last_reminded_at' => 'datetime',
        ];
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function balance(): string
    {
        return bcsub((string) $this->amount_due, (string) $this->amount_paid, 2);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [DueStatus::Due, DueStatus::Partial], true);
    }
}
