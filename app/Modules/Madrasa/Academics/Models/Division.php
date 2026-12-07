<?php

namespace App\Modules\Madrasa\Academics\Models;

use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Madrasa\Attendance\Models\AttendanceSheet;
use App\Modules\Madrasa\Students\Models\StudentEnrollment;
use App\Modules\Madrasa\Teachers\Models\Teacher;
use App\Modules\Madrasa\Teachers\Models\TeacherClassAssignment;
use App\Modules\Madrasa\Teachers\Models\TeacherSubjectAssignment;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('divisions')]
#[Fillable(['academic_year_id', 'class_id', 'name', 'capacity'])]
class Division extends Model
{
    use BelongsToMasjid, TracksUsers;

    protected function casts(): array
    {
        return ['capacity' => 'integer'];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function madrasaClass(): BelongsTo
    {
        return $this->belongsTo(MadrasaClass::class, 'class_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function attendanceSheets(): HasMany
    {
        return $this->hasMany(AttendanceSheet::class);
    }

    public function classAssignments(): HasMany
    {
        return $this->hasMany(TeacherClassAssignment::class);
    }

    public function subjectAssignments(): HasMany
    {
        return $this->hasMany(TeacherSubjectAssignment::class);
    }

    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(Teacher::class, 'teacher_class_assignments')->withPivot('is_class_teacher');
    }

    /** e.g. "Class 1 – A" in the current locale. */
    public function label(): string
    {
        return trim(($this->madrasaClass?->name ?? '').' – '.$this->name, ' –');
    }
}
