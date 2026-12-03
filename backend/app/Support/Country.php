<?php

namespace App\Support;

/**
 * Countries for nationalities: ISO 3166-1 alpha-2 codes (config/countries.php), names in
 * lang/{locale}/countries.php.
 */
final class Country
{
    /** @return list<string> */
    public static function codes(): array
    {
        return (array) config('countries.codes', []);
    }

    /** ISO 3166-1 numeric code (LY → 434), as travel partners use. */
    public static function numeric(?string $code): ?int
    {
        $number = $code === null ? null : (config('countries.numeric')[$code] ?? null);

        return is_int($number) ? $number : null;
    }

    public static function label(?string $code): ?string
    {
        return $code === null ? null : __("countries.{$code}");
    }

    /** @return array{value: string, label: string}|null */
    public static function toArray(?string $code): ?array
    {
        return $code === null ? null : ['value' => $code, 'label' => (string) self::label($code)];
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (string $code) => ['value' => $code, 'label' => (string) self::label($code)], self::codes());
    }
}
