<?php

namespace App\Core\Workflow;

use App\Core\Tenancy\BelongsToMasjid;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Workflow trail (submitted, verified, approved, rejected, published, reversed…)
 * for any approvable record: transactions, marriages, welfare requests, results.
 */
#[Table('approval_records')]
#[WithoutTimestamps]
#[Fillable(['approvable_type', 'approvable_id', 'action', 'from_status', 'to_status', 'comment', 'acted_by', 'acted_at'])]
class ApprovalRecord extends Model
{
    use BelongsToMasjid;

    protected function casts(): array
    {
        return ['acted_at' => 'datetime'];
    }

    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acted_by');
    }
}
