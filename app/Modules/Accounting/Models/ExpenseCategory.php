<?php

namespace App\Modules\Accounting\Models;

use App\Core\Support\Concerns\TracksUsers;
use App\Core\Tenancy\BelongsToMasjid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

#[Table('expense_categories')]
#[Fillable(['code', 'name', 'requires_approval', 'is_system', 'is_active', 'sort_order'])]
class ExpenseCategory extends Model
{
    use BelongsToMasjid, HasTranslations, TracksUsers;

    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'requires_approval' => 'boolean',
            'is_system' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** Zakat / restricted funds that may pay this category. */
    public function funds(): BelongsToMany
    {
        return $this->belongsToMany(Fund::class, 'fund_expense_categories');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
