<?php

namespace App\Modules\Madrasa\Teachers\Models;

use App\Core\Audit\Auditable;
use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Models\User;
use App\Modules\Community\Models\Resident;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Teachers\Enums\TeacherStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Teacher-specific data. Personal details live on the linked resident. */
#[Table('teachers')]
#[Fillable(['code', 'resident_id', 'user_id', 'qualification', 'joining_date', 'leaving_date', 'status', 'notes'])]
class Teacher extends Model
{
    use Auditable, BelongsToMasjid, SoftDeletes, TracksUsers;

    protected function casts(): array
    {
        return [
            'status' => TeacherStatus::class,
            'joining_date' => 'date',
            'leaving_date' => 'date',
        ];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function classAssignments(): HasMany
    {
        return $this->hasMany(TeacherClassAssignment::class);
    }

    public function subjectAssignments(): HasMany
    {
        return $this->hasMany(TeacherSubjectAssignment::class);
    }

    public function divisions(): BelongsToMany
    {
        return $this->belongsToMany(Division::class, 'teacher_class_assignments')->withPivot('is_class_teacher');
    }

    /**
     * Divisions this teacher may work with in the given year: any class or subject assignment.
     *
     * @return list<int>
     */
    public function assignedDivisionIds(?AcademicYear $year): array
    {
        if (! $year) {
            return [];
        }

        $fromClasses = $this->classAssignments()
            ->whereHas('division', fn ($q) => $q->where('academic_year_id', $year->id))
            ->pluck('division_id');

        $fromSubjects = $this->subjectAssignments()
            ->whereHas('division', fn ($q) => $q->where('academic_year_id', $year->id))
            ->pluck('division_id');

        return $fromClasses->merge($fromSubjects)->unique()->values()->map(fn ($id) => (int) $id)->all();
    }
}
