<?php

namespace App\Modules\Community\Models;

use App\Core\Tenancy\BelongsToMasjid;
use App\Models\User;
use App\Modules\Community\Enums\ResidentHistoryEvent;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('resident_history')]
#[Fillable(['resident_id', 'event', 'from_household_id', 'to_household_id', 'from_status', 'to_status', 'effective_date', 'reason', 'created_by'])]
class ResidentHistory extends Model
{
    use BelongsToMasjid;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'event' => ResidentHistoryEvent::class,
            'effective_date' => 'date',
        ];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function fromHousehold(): BelongsTo
    {
        return $this->belongsTo(Household::class, 'from_household_id');
    }

    public function toHousehold(): BelongsTo
    {
        return $this->belongsTo(Household::class, 'to_household_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
