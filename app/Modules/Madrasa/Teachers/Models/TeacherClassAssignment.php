<?php

namespace App\Modules\Madrasa\Teachers\Models;

use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Madrasa\Academics\Models\Division;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** class_teacher_division_id is a generated column — never written by the application. */
#[Table('teacher_class_assignments')]
#[Fillable(['teacher_id', 'division_id', 'is_class_teacher'])]
class TeacherClassAssignment extends Model
{
    use BelongsToMasjid, TracksUsers;

    protected function casts(): array
    {
        return ['is_class_teacher' => 'boolean'];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }
}
