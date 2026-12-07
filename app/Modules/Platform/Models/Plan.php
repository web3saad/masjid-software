<?php

namespace App\Modules\Platform\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('plans')]
#[Fillable(['name', 'price_monthly', 'description', 'is_active', 'sort_order'])]
class Plan extends Model
{
    protected function casts(): array
    {
        return ['price_monthly' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function masjids(): HasMany
    {
        return $this->hasMany(Masjid::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('price_monthly');
    }
}
