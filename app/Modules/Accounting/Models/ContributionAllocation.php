<?php

namespace App\Modules\Accounting\Models;

use App\Core\Tenancy\BelongsToMasjid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('contribution_allocations')]
#[Fillable(['contribution_due_id', 'transaction_id', 'amount'])]
class ContributionAllocation extends Model
{
    use BelongsToMasjid;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function due(): BelongsTo
    {
        return $this->belongsTo(ContributionDue::class, 'contribution_due_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
