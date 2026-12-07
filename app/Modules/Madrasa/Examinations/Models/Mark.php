<?php

namespace App\Modules\Madrasa\Examinations\Models;

use App\Core\Audit\Auditable;
use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Models\User;
use App\Modules\Madrasa\Examinations\Enums\MarkStatus;
use App\Modules\Madrasa\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('marks')]
#[Fillable(['examination_subject_id', 'student_enrollment_id', 'marks_obtained', 'is_absent', 'grade', 'remarks', 'status', 'entered_by'])]
class Mark extends Model
{
    use Auditable, BelongsToMasjid, TracksUsers;

    protected function casts(): array
    {
        return [
            'marks_obtained' => 'decimal:2',
            'is_absent' => 'boolean',
            'status' => MarkStatus::class,
        ];
    }

    public function examinationSubject(): BelongsTo
    {
        return $this->belongsTo(ExaminationSubject::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }
}
