<?php

namespace App\Modules\Madrasa\Students\Models;

use App\Core\Audit\Auditable;
use App\Core\Support\Concerns\TracksUsers;
use App\Core\Support\Text\TextNormalizer;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Community\Enums\Gender;
use App\Modules\Madrasa\Students\Enums\StudentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A madrasa student. Personal details are the student's own; students are not part of the Jamaat person register. */
#[Table('students')]
#[Fillable([
    'code', 'admission_no', 'full_name', 'full_name_local', 'gender', 'date_of_birth', 'father_name',
    'mother_name', 'mobile', 'address', 'admission_date', 'guardian_name', 'guardian_relation', 'guardian_mobile', 'previous_institution', 'status', 'left_on', 'leaving_reason', 'notes',
])]
class Student extends Model
{
    use Auditable, BelongsToMasjid, SoftDeletes, TracksUsers;

    protected static function booted(): void
    {
        static::saving(function (Student $student): void {
            $student->full_name = TextNormalizer::clean($student->full_name);
            $student->full_name_local = TextNormalizer::clean($student->full_name_local);
        });
    }

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'date_of_birth' => 'date',
            'status' => StudentStatus::class,
            'admission_date' => 'date',
            'left_on' => 'date',
        ];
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

    /** Name in the local script when the UI is Kannada/Malayalam and one is recorded. */
    public function displayName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale !== 'en' && filled($this->full_name_local) ? $this->full_name_local : $this->full_name;
    }

    public function age(): ?int
    {
        return $this->date_of_birth?->age;
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', StudentStatus::Active);
    }
}
