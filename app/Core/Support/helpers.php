<?php

use App\Core\Support\Money;
use App\Core\Tenancy\Tenancy;

if (! function_exists('money')) {
    /**
     * ₹ with Indian digit grouping (₹1,00,000.00). Western digits in every locale.
     */
    function money(string|int|float|null $amount, bool $withSymbol = true): string
    {
        return Money::format($amount, $withSymbol);
    }
}

if (! function_exists('num')) {
    /**
     * Whole number with Indian digit grouping (1,00,000).
     */
    function num(int|float|string|null $value): string
    {
        return Money::number($value);
    }
}

if (! function_exists('tenant_id')) {
    /** Id of the masjid the current request or task works for, or null (platform / guest). */
    function tenant_id(): ?int
    {
        return app(Tenancy::class)->id();
    }
}
