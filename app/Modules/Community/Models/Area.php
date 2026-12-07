<?php

namespace App\Modules\Community\Models;

use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use Database\Factories\AreaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

/** Locality / area — translatable lookup. */
#[Table('areas')]
#[UseFactory(AreaFactory::class)]
#[Fillable(['name', 'code', 'sort_order', 'is_active'])]
class Area extends Model
{
    use BelongsToMasjid, HasFactory, HasTranslations, SoftDeletes, TracksUsers;

    public array $translatable = ['name'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function households(): HasMany
    {
        return $this->hasMany(Household::class);
    }
}
