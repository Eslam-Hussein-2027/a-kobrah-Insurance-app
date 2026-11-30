<?php

namespace App\Support;

/**
 * LYD amounts in API answers: two decimals, or three when there are dirhams
 * ("170.00", "110.275"). Amounts are stored with 3 decimals.
 */
final class Money
{
    public static function format(string|int|float|null $amount): ?string
    {
        if ($amount === null) {
            return null;
        }

        $value = round((float) $amount, 3);
        $decimals = ((int) round($value * 1000)) % 10 !== 0 ? 3 : 2;

        return number_format($value, $decimals, '.', '');
    }
}
