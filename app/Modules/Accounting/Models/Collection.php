<?php

namespace App\Modules\Accounting\Models;

use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A one-off collection from households: Eid, a building fund, an event. */
#[Table('collections')]
#[Fillable(['name', 'description', 'income_category_id', 'default_amount', 'due_date', 'status'])]
class Collection extends Model
{
    use BelongsToMasjid, TracksUsers;

    public const OPEN = 'open';

    public const CLOSED = 'closed';

    protected function casts(): array
    {
        return ['default_amount' => 'decimal:2', 'due_date' => 'date'];
    }

    public function incomeCategory(): BelongsTo
    {
        return $this->belongsTo(IncomeCategory::class);
    }

    public function dues(): HasMany
    {
        return $this->hasMany(CollectionDue::class);
    }

    public function isOpen(): bool
    {
        return $this->status === self::OPEN;
    }
}
