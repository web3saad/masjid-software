<?php

namespace App\Modules\Madrasa\Students\Models;

use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Attendance\Models\Attendance;
use App\Modules\Madrasa\Examinations\Models\Mark;
use App\Modules\Madrasa\Examinations\Models\ReportCard;
use App\Modules\Madrasa\Students\Enums\EnrollmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One row per student per academic year — keeps the full class history. */
#[Table('student_enrollments')]
#[Fillable(['student_id', 'academic_year_id', 'division_id', 'roll_number', 'status', 'enrolled_on', 'ended_on'])]
class StudentEnrollment extends Model
{
    use BelongsToMasjid, TracksUsers;

    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'roll_number' => 'integer',
            'enrolled_on' => 'date',
            'ended_on' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class);
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', EnrollmentStatus::Active);
    }
}
