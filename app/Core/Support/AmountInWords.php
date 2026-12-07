<?php

namespace App\Core\Support;

/**
 * "Rupees One Lakh Twenty Thousand and Fifty Paise Only" — Indian numbering (lakh, crore).
 * English only; Kannada/Malayalam documents show the figure without words.
 */
final class AmountInWords
{
    private const ONES = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve',
        'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];

    private const TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    public static function rupees(string $amount): string
    {
        [$whole, $fraction] = array_pad(explode('.', number_format((float) $amount, 2, '.', '')), 2, '00');
        $rupees = (int) $whole;
        $paise = (int) $fraction;

        $words = 'Rupees '.($rupees === 0 ? 'Zero' : self::words($rupees));

        if ($paise > 0) {
            $words .= ' and '.self::words($paise).' Paise';
        }

        return $words.' Only';
    }

    private static function words(int $n): string
    {
        $parts = [];

        foreach ([[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand'], [100, 'Hundred']] as [$unit, $name]) {
            if ($n >= $unit) {
                $parts[] = self::words(intdiv($n, $unit)).' '.$name;
                $n %= $unit;
            }
        }

        if ($n > 0) {
            $parts[] = $n < 20 ? self::ONES[$n] : trim(self::TENS[intdiv($n, 10)].' '.self::ONES[$n % 10]);
        }

        return implode(' ', $parts);
    }
}
