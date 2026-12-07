<?php

namespace App\Modules\Madrasa\Academics\Models;

use App\Core\Tenancy\BelongsToMasjid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

#[Table('grade_scale_bands')]
#[WithoutTimestamps]
#[Fillable(['grade_scale_id', 'grade', 'min_percentage', 'max_percentage', 'label', 'is_passing', 'sort_order'])]
class GradeScaleBand extends Model
{
    use BelongsToMasjid, HasTranslations;

    public array $translatable = ['label'];

    protected function casts(): array
    {
        return [
            'min_percentage' => 'decimal:2',
            'max_percentage' => 'decimal:2',
            'is_passing' => 'boolean',
        ];
    }

    public function gradeScale(): BelongsTo
    {
        return $this->belongsTo(GradeScale::class);
    }
}
