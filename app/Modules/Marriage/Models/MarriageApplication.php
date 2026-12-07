<?php

namespace App\Modules\Marriage\Models;

use App\Core\Audit\Auditable;
use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Core\Workflow\ApprovalRecord;
use App\Models\User;
use App\Modules\Marriage\Enums\MarriageSide;
use App\Modules\Marriage\Enums\MarriageStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Table('marriage_applications')]
#[Fillable([
    'application_no', 'status', 'nikah_date', 'nikah_time', 'venue', 'venue_mahallu', 'mahr_description',
    'mahr_amount', 'officiant_name', 'internal_notes', 'record_no', 'submitted_at', 'approved_at',
    'completed_at', 'approved_by', 'rejection_reason',
])]
class MarriageApplication extends Model
{
    use Auditable, BelongsToMasjid, TracksUsers;

    /** Statuses that still await a decision (shown as "pending applications"). */
    public const OPEN_STATUSES = [
        MarriageStatus::Submitted,
        MarriageStatus::UnderVerification,
        MarriageStatus::DocumentsRequired,
    ];

    protected function casts(): array
    {
        return [
            'status' => MarriageStatus::class,
            'nikah_date' => 'date',
            'mahr_amount' => 'decimal:2',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function parties(): HasMany
    {
        return $this->hasMany(MarriageParty::class);
    }

    public function groom(): HasOne
    {
        return $this->hasOne(MarriageParty::class)->where('side', MarriageSide::Groom);
    }

    public function bride(): HasOne
    {
        return $this->hasOne(MarriageParty::class)->where('side', MarriageSide::Bride);
    }

    public function witnesses(): HasMany
    {
        return $this->hasMany(MarriageWitness::class)->orderBy('sort_order');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(MarriageDocument::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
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
