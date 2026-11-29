<?php

namespace App\Support;

/**
 * Indian numbering system amount in words: 1,25,430.50 ->
 * "Rupees One Lakh Twenty Five Thousand Four Hundred Thirty and Fifty Paise Only".
 */
class AmountInWords
{
    private const ONES = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];

    private const TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    public static function inr(float $amount): string
    {
        $rupees = (int) floor(round($amount, 2));
        $paise = (int) round(($amount - $rupees) * 100);

        $words = 'Rupees '.($rupees === 0 ? 'Zero' : self::convert($rupees));
        if ($paise > 0) {
            $words .= ' and '.self::twoDigits($paise).' Paise';
        }

        return $words.' Only';
    }

    private static function convert(int $n): string
    {
        $parts = [];
        foreach ([[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand'], [100, 'Hundred']] as [$value, $label]) {
            if ($n >= $value) {
                $count = intdiv($n, $value);
                $parts[] = ($value === 10000000 ? self::convert($count) : self::twoDigits($count)).' '.$label;
                $n %= $value;
            }
        }
        if ($n > 0) {
            $parts[] = self::twoDigits($n);
        }

        return implode(' ', $parts);
    }

    private static function twoDigits(int $n): string
    {
        if ($n < 20) {
            return self::ONES[$n];
        }

        return trim(self::TENS[intdiv($n, 10)].' '.self::ONES[$n % 10]);
    }
}
