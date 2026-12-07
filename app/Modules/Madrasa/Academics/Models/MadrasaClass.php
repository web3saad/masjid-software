<?php

namespace App\Modules\Madrasa\Academics\Models;

use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

/** A permanent class level (Class 1, Class 2…). "Class" is a reserved word in PHP. */
#[Table('classes')]
#[Fillable(['name', 'level', 'is_active'])]
class MadrasaClass extends Model
{
    use BelongsToMasjid, HasTranslations, SoftDeletes, TracksUsers;

    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function divisions(): HasMany
    {
        return $this->hasMany(Division::class, 'class_id');
    }

    public function classSubjects(): HasMany
    {
        return $this->hasMany(ClassSubject::class, 'class_id');
    }
}
