<?php

namespace App\Services\Regulator\Lisa;

/**
 * Money from the authority: LYD with up to 3 decimals (e.g. 110.275), kept as a string.
 */
final class LisaAmount
{
    public static function format(mixed $value): string
    {
        return number_format(round((float) $value, 3), 3, '.', '');
    }
}
