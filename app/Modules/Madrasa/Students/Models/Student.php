<?php

namespace App\Modules\Madrasa\Students\Models;

use App\Core\Audit\Auditable;
use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Community\Models\Resident;
use App\Modules\Madrasa\Students\Enums\StudentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Student-specific data. Name, DOB, gender, parents and photo come from the linked resident. */
#[Table('students')]
#[Fillable([
    'code', 'admission_no', 'resident_id', 'admission_date', 'guardian_name', 'guardian_relation',
    'guardian_mobile', 'guardian_resident_id', 'previous_institution', 'status', 'left_on', 'leaving_reason', 'notes',
])]
class Student extends Model
{
    use Auditable, BelongsToMasjid, SoftDeletes, TracksUsers;

    protected function casts(): array
    {
        return [
            'status' => StudentStatus::class,
            'admission_date' => 'date',
            'left_on' => 'date',
        ];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'guardian_resident_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    /** Enrollment in the current academic year. */
    public function currentEnrollment(): HasOne
    {
        return $this->hasOne(StudentEnrollment::class)
            ->whereHas('academicYear', fn (Builder $q) => $q->where('is_current', true));
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', StudentStatus::Active);
    }
}
