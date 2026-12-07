<?php

namespace App\Modules\Marriage\Models;

use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use App\Modules\Marriage\Enums\MarriageSide;
use App\Modules\Marriage\Enums\PreviousMaritalStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Groom or bride details as they were at application time (deliberate snapshot). */
#[Table('marriage_parties')]
#[Fillable([
    'marriage_application_id', 'side', 'resident_id', 'household_id', 'full_name', 'full_name_local',
    'date_of_birth', 'father_name', 'mother_name', 'address', 'mobile', 'occupation', 'education',
    'mahallu_name', 'previous_marital_status', 'guardian_name', 'guardian_relation', 'guardian_mobile',
    'guardian_resident_id',
])]
class MarriageParty extends Model
{
    use BelongsToMasjid, TracksUsers;

    protected function casts(): array
    {
        return [
            'side' => MarriageSide::class,
            'previous_marital_status' => PreviousMaritalStatus::class,
            'date_of_birth' => 'date',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(MarriageApplication::class, 'marriage_application_id');
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'guardian_resident_id');
    }
}
