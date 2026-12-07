<?php

namespace App\Modules\Madrasa\Teachers\Models;

use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Academics\Models\Subject;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('teacher_subject_assignments')]
#[Fillable(['teacher_id', 'division_id', 'subject_id'])]
class TeacherSubjectAssignment extends Model
{
    use BelongsToMasjid, TracksUsers;

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
