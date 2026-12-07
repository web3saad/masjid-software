<?php

namespace App\Modules\Events\Models;

use App\Core\Files\File;
use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Events\Enums\EventCategory;
use App\Modules\Events\Enums\EventStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('events')]
#[Fillable(['title', 'description', 'category', 'starts_at', 'ends_at', 'is_all_day', 'venue', 'status'])]
class Event extends Model
{
    use BelongsToMasjid, SoftDeletes, TracksUsers;

    protected function casts(): array
    {
        return [
            'category' => EventCategory::class,
            'status' => EventStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_all_day' => 'boolean',
        ];
    }

    public function files(): MorphMany
    {
        return $this->morphMany(File::class, 'fileable');
    }

    public function scopeUpcoming(Builder $query): void
    {
        $query->where('status', EventStatus::Scheduled)
            ->where('starts_at', '>=', now()->startOfDay())
            ->orderBy('starts_at');
    }
}
