<?php

namespace App\Modules\Madrasa\Examinations\Models;

use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Madrasa\Examinations\Enums\ResultStatus;
use App\Modules\Madrasa\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Result snapshot; frozen once published. */
#[Table('report_cards')]
#[Fillable([
    'examination_id', 'student_enrollment_id', 'total_max', 'total_obtained', 'percentage', 'grade', 'rank',
    'result', 'teacher_remarks', 'principal_remarks', 'computed_at', 'published_at',
])]
class ReportCard extends Model
{
    use BelongsToMasjid, TracksUsers;

    protected function casts(): array
    {
        return [
            'total_max' => 'decimal:2',
            'total_obtained' => 'decimal:2',
            'percentage' => 'decimal:2',
            'rank' => 'integer',
            'result' => ResultStatus::class,
            'computed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(Examination::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }
}
