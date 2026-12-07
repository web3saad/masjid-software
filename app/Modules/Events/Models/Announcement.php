<?php

namespace App\Modules\Events\Models;

use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Events\Enums\AnnouncementAudience;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('announcements')]
#[Fillable(['title', 'body', 'audience', 'is_pinned', 'published_at', 'expires_at'])]
class Announcement extends Model
{
    use BelongsToMasjid, SoftDeletes, TracksUsers;

    protected function casts(): array
    {
        return [
            'audience' => AnnouncementAudience::class,
            'is_pinned' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /** Published, not expired, and addressed to the given audience (or everyone). */
    public function scopeVisibleTo(Builder $query, AnnouncementAudience $audience): void
    {
        $query->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->whereIn('audience', [AnnouncementAudience::All, $audience])
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at');
    }
}
