<?php

namespace App\Modules\Registry\Models;

use App\Core\Audit\Auditable;
use App\Core\Files\File;
use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Table('birth_records')]
#[Fillable(['registration_no', 'child_resident_id', 'household_id', 'father_id', 'mother_id', 'place_of_birth', 'time_of_birth', 'informant_name', 'registered_on', 'notes'])]
class BirthRecord extends Model
{
    use Auditable, BelongsToMasjid, TracksUsers;

    protected function casts(): array
    {
        return ['registered_on' => 'date'];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'child_resident_id');
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function father(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'father_id');
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'mother_id');
    }

    public function files(): MorphMany
    {
        return $this->morphMany(File::class, 'fileable');
    }
}
