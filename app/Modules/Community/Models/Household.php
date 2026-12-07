<?php

namespace App\Modules\Community\Models;

use App\Core\Audit\Auditable;
use App\Core\Files\File;
use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Accounting\Models\ContributionDue;
use App\Modules\Accounting\Models\Transaction;
use App\Modules\Community\Enums\HouseholdStatus;
use App\Modules\Registry\Models\BirthRecord;
use App\Modules\Welfare\Models\WelfareRequest;
use Database\Factories\HouseholdFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Table('households')]
#[UseFactory(HouseholdFactory::class)]
#[Fillable(['code', 'house_name', 'house_number', 'address_line', 'area_id', 'post_office', 'pin_code', 'head_resident_id', 'mobile', 'registration_date', 'status', 'monthly_contribution', 'archived_at', 'notes'])]
class Household extends Model
{
    use Auditable, BelongsToMasjid, HasFactory, TracksUsers;

    protected function casts(): array
    {
        return [
            'status' => HouseholdStatus::class,
            'registration_date' => 'date',
            'monthly_contribution' => 'decimal:2',
            'archived_at' => 'datetime',
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function head(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'head_resident_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(Resident::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function contributionDues(): HasMany
    {
        return $this->hasMany(ContributionDue::class);
    }

    public function welfareRequests(): HasMany
    {
        return $this->hasMany(WelfareRequest::class);
    }

    public function birthRecords(): HasMany
    {
        return $this->hasMany(BirthRecord::class);
    }

    public function files(): MorphMany
    {
        return $this->morphMany(File::class, 'fileable');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', HouseholdStatus::Active);
    }

    public function scopeNotArchived(Builder $query): void
    {
        $query->where('status', '!=', HouseholdStatus::Archived);
    }
}
