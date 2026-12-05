<?php

namespace App\Core\Support;

use NumberFormatter;

/**
 * Display formatting for money and counts. Arithmetic on money uses bcmath
 * in the services — never floats.
 */
final class Money
{
    private static ?NumberFormatter $decimal = null;

    private static ?NumberFormatter $integer = null;

    public static function format(string|int|float|null $amount, bool $withSymbol = true): string
    {
        self::$decimal ??= tap(new NumberFormatter('en_IN', NumberFormatter::DECIMAL), function (NumberFormatter $f): void {
            $f->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, 2);
            $f->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, 2);
        });

        $value = (float) ($amount ?? 0);
        $formatted = self::$decimal->format(abs($value));

        return ($value < 0 ? '−' : '').($withSymbol ? '₹' : '').$formatted;
    }

    public static function number(int|float|string|null $value): string
    {
        self::$integer ??= new NumberFormatter('en_IN', NumberFormatter::DECIMAL);

        return self::$integer->format((float) ($value ?? 0));
    }
}
