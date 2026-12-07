<?php

namespace App\Modules\Welfare\Models;

use App\Core\Audit\Auditable;
use App\Core\Files\File;
use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Core\Workflow\ApprovalRecord;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use App\Modules\Welfare\Enums\WelfareCategory;
use App\Modules\Welfare\Enums\WelfareStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Table('welfare_requests')]
#[Fillable([
    'request_no', 'applicant_resident_id', 'household_id', 'category', 'requested_amount', 'approved_amount',
    'description', 'verification_notes', 'status', 'is_confidential', 'verified_by', 'verified_at',
    'decided_by', 'decided_at', 'rejection_reason',
])]
class WelfareRequest extends Model
{
    use Auditable, BelongsToMasjid, TracksUsers;

    public const OPEN_STATUSES = [WelfareStatus::Submitted, WelfareStatus::UnderVerification];

    protected function casts(): array
    {
        return [
            'category' => WelfareCategory::class,
            'status' => WelfareStatus::class,
            'requested_amount' => 'decimal:2',
            'approved_amount' => 'decimal:2',
            'is_confidential' => 'boolean',
            'verified_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'applicant_resident_id');
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(WelfarePayment::class);
    }

    public function files(): MorphMany
    {
        return $this->morphMany(File::class, 'fileable');
    }

    public function approvals(): MorphMany
    {
        return $this->morphMany(ApprovalRecord::class, 'approvable');
    }

    public function scopeAwaitingDecision(Builder $query): void
    {
        $query->whereIn('status', self::OPEN_STATUSES);
    }
}
