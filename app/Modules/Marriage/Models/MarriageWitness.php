<?php

namespace App\Modules\Marriage\Models;

use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Community\Models\Resident;
use App\Modules\Marriage\Enums\MarriageSide;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('marriage_witnesses')]
#[Fillable(['marriage_application_id', 'side', 'full_name', 'father_name', 'address', 'mobile', 'resident_id', 'sort_order'])]
class MarriageWitness extends Model
{
    use BelongsToMasjid, TracksUsers;

    protected function casts(): array
    {
        return ['side' => MarriageSide::class];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(MarriageApplication::class, 'marriage_application_id');
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }
}
