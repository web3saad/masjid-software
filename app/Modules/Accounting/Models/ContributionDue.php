<?php

namespace App\Modules\Accounting\Models;

use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Accounting\Enums\DueStatus;
use App\Modules\Community\Models\Household;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('contribution_dues')]
#[Fillable(['household_id', 'period', 'amount_due', 'amount_paid', 'status', 'waived_by', 'waived_reason', 'last_reminded_at'])]
class ContributionDue extends Model
{
    use BelongsToMasjid, TracksUsers;

    protected function casts(): array
    {
        return [
            'period' => 'date',
            'amount_due' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'status' => DueStatus::class,
            'last_reminded_at' => 'datetime',
        ];
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(ContributionAllocation::class);
    }
}
