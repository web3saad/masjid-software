<?php

namespace App\Modules\Madrasa\Attendance\Models;

use App\Core\Audit\Auditable;
use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Madrasa\Attendance\Enums\AttendanceStatus;
use App\Modules\Madrasa\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('attendance')]
#[Fillable(['attendance_sheet_id', 'student_enrollment_id', 'attendance_date', 'session', 'status', 'remarks'])]
class Attendance extends Model
{
    use Auditable, BelongsToMasjid, TracksUsers;

    protected function casts(): array
    {
        return [
            'status' => AttendanceStatus::class,
            'attendance_date' => 'date',
            'session' => 'integer',
        ];
    }

    public function sheet(): BelongsTo
    {
        return $this->belongsTo(AttendanceSheet::class, 'attendance_sheet_id');
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }
}
