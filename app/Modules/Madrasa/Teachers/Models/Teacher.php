<?php

namespace App\Modules\Madrasa\Teachers\Models;

use App\Core\Audit\Auditable;
use App\Core\Support\Concerns\TracksUsers;
use App\Core\Support\Text\TextNormalizer;
use App\Core\Tenancy\BelongsToMasjid;
use App\Models\User;
use App\Modules\Community\Enums\Gender;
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

/** A madrasa teacher. Personal details are the teacher's own; teachers are not part of the Jamaat person register. */
#[Table('teachers')]
#[Fillable(['code', 'full_name', 'full_name_local', 'gender', 'date_of_birth', 'father_name', 'mobile', 'address', 'user_id', 'qualification', 'joining_date', 'leaving_date', 'status', 'notes'])]
class Teacher extends Model
{
    use Auditable, BelongsToMasjid, SoftDeletes, TracksUsers;

    protected static function booted(): void
    {
        static::saving(function (Teacher $teacher): void {
            $teacher->full_name = TextNormalizer::clean($teacher->full_name);
            $teacher->full_name_local = TextNormalizer::clean($teacher->full_name_local);
        });
    }

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'date_of_birth' => 'date',
            'status' => TeacherStatus::class,
            'joining_date' => 'date',
            'leaving_date' => 'date',
        ];
    }

    /** Name in the local script when the UI is Kannada/Malayalam and one is recorded. */
    public function displayName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale !== 'en' && filled($this->full_name_local) ? $this->full_name_local : $this->full_name;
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
