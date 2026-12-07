<?php

namespace App\Modules\Registry\Models;

use App\Core\Audit\Auditable;
use App\Core\Files\File;
use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Community\Models\Resident;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Table('death_records')]
#[Fillable([
    'registration_no', 'resident_id', 'date_of_death', 'time_of_death', 'place_of_death', 'cause_of_death',
    'burial_date', 'burial_place', 'grave_reference', 'informant_name', 'informant_relation', 'registered_on', 'notes',
])]
class DeathRecord extends Model
{
    use Auditable, BelongsToMasjid, TracksUsers;

    protected function casts(): array
    {
        return [
            'date_of_death' => 'date',
            'burial_date' => 'date',
            'registered_on' => 'date',
        ];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function files(): MorphMany
    {
        return $this->morphMany(File::class, 'fileable');
    }
}
