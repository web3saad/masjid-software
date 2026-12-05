<?php

namespace App\Core\Support\Enums;

use Illuminate\Support\Str;

/**
 * Shared behaviour for backed string enums whose values are shown to users.
 *
 * Labels live in lang/{locale}/enums.php under a group named after the enum
 * class in snake_case, e.g. ResidentStatus::Active → enums.resident_status.active.
 */
trait HasLabel
{
    public function label(): string
    {
        return __('enums.'.static::translationGroup().'.'.$this->value);
    }

    /**
     * Visual tone used by <x-ui.badge>: success, warning, danger, info, accent or neutral.
     */
    public function tone(): string
    {
        return 'neutral';
    }

    public static function translationGroup(): string
    {
        return Str::snake(class_basename(static::class));
    }

    /**
     * @return array<string, string> value => translated label, for selects and filters.
     */
    public static function options(): array
    {
        $options = [];

        foreach (static::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, static::cases());
    }
}
