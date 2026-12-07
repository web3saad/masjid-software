<?php

namespace App\Modules\Madrasa\Attendance\Models;

use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Models\User;
use App\Modules\Madrasa\Academics\Models\Division;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One attendance sheet per division, date and session. */
#[Table('attendance_sheets')]
#[Fillable(['division_id', 'attendance_date', 'session', 'marked_by', 'submitted_at'])]
class AttendanceSheet extends Model
{
    use BelongsToMasjid, TracksUsers;

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'session' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    public function records(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
