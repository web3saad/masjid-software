<?php

namespace App\Modules\Madrasa\Academics\Models;

use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Madrasa\Examinations\Models\Examination;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('grade_scales')]
#[Fillable(['name', 'is_default', 'is_locked'])]
class GradeScale extends Model
{
    use BelongsToMasjid, TracksUsers;

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_locked' => 'boolean',
        ];
    }

    public function bands(): HasMany
    {
        return $this->hasMany(GradeScaleBand::class)->orderBy('sort_order');
    }

    public function examinations(): HasMany
    {
        return $this->hasMany(Examination::class);
    }
}
