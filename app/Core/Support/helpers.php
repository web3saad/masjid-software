<?php

use App\Core\Support\Money;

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
