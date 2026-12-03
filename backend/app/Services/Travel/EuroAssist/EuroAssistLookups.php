<?php

namespace App\Services\Travel\EuroAssist;

use App\Support\Country;
use Illuminate\Support\Str;

/**
 * GET /Policy/getPloiciesLookUps: the plans, zones, countries, policy types and relationships the
 * company's account may use, each as id => name.
 *
 * Their ids are their own: countries are numbered 1, 2, 3… (not ISO), and the relationships are
 * Son / Daughter / Spouse. Our nationalities and relationships are matched to them by name here.
 */
final readonly class EuroAssistLookups
{
    /**
     * @param  array<int, string>  $policyTypes
     * @param  array<int, string>  $plans
     * @param  array<int, string>  $zones
     * @param  array<int, string>  $countries
     * @param  array<int, string>  $relationships
     * @param  array<int, list<string>>  $countryCodes  country id => the codes they send with it (ISO alpha-2, numeric), if any
     */
    public function __construct(
        public array $policyTypes,
        public array $plans,
        public array $zones,
        public array $countries,
        public array $relationships,
        public array $countryCodes = [],
    ) {}

    /**
     * @param  array<string, mixed>  $body
     */
    public static function fromArray(array $body): self
    {
        $countries = EuroAssistDraft::pick($body, ['countries']);

        return new self(
            policyTypes: self::list(EuroAssistDraft::pick($body, ['ploicyTypes', 'policyTypes'])),
            plans: self::list(EuroAssistDraft::pick($body, ['plans'])),
            zones: self::list(EuroAssistDraft::pick($body, ['zones'])),
            countries: self::list($countries),
            relationships: self::list(EuroAssistDraft::pick($body, ['relationships'])),
            countryCodes: self::codes($countries),
        );
    }

    /**
     * Their id for one of our nationalities (ISO alpha-2): by the code when they send codes, otherwise by
     * the country's English name (or another name it is known by, config countries.other_names).
     */
    public function countryId(?string $code): ?int
    {
        if ($code === null || $code === '') {
            return null;
        }

        $code = strtoupper($code);
        $numeric = Country::numeric($code);

        foreach ($this->countryCodes as $id => $codes) {
            if (in_array($code, $codes, true) || ($numeric !== null && in_array((string) $numeric, $codes, true))) {
                return $id;
            }
        }

        $names = [__("countries.{$code}", [], 'en'), ...(array) (config('countries.other_names')[$code] ?? [])];
        $index = $this->countryIndex();

        foreach ($names as $name) {
            $id = $index[self::nameKey((string) $name)] ?? null;

            if ($id !== null) {
                return $id;
            }
        }

        // Their name has a few more words ("Moldova, Republic of"): only when one country fits.
        $words = self::words((string) $names[0]);
        $fits = $words === [] ? [] : array_keys(array_filter(
            $this->countries,
            fn (string $name) => array_diff($words, self::words($name)) === [],
        ));

        return count($fits) === 1 ? $fits[0] : null;
    }

    /**
     * Their id for a member of the trip, by our relationship (to the account holder) and gender:
     * spouse, son / daughter, father / mother… Null when they have none for it.
     */
    public function relationshipId(?string $relationship, ?string $gender): ?int
    {
        $wanted = match ($relationship) {
            'spouse' => ['spouse', 'wife', 'husband'],
            'child' => match ($gender) {
                'male' => ['son', 'child'],
                'female' => ['daughter', 'child'],
                default => ['child'],
            },
            'parent' => match ($gender) {
                'male' => ['father', 'parent'],
                'female' => ['mother', 'parent'],
                default => ['parent'],
            },
            'sibling' => match ($gender) {
                'male' => ['brother', 'sibling'],
                'female' => ['sister', 'sibling'],
                default => ['sibling'],
            },
            default => [],
        };

        foreach ($wanted as $word) {
            foreach ($this->relationships as $id => $name) {
                if (in_array($word, self::words($name), true)) {
                    return $id;
                }
            }
        }

        return null;
    }

    /** @return array<string, int> name key => id, for names only one country has */
    private function countryIndex(): array
    {
        $index = [];
        $seen = [];

        foreach ($this->countries as $id => $name) {
            $key = self::nameKey($name);
            $seen[$key] = ($seen[$key] ?? 0) + 1;
            $index[$key] = $id;
        }

        return array_filter($index, fn (int $id, string $key) => $key !== '' && $seen[$key] === 1, ARRAY_FILTER_USE_BOTH);
    }

    /** The words of a name in any order: "Korea, Republic of" and "Republic of Korea" are the same. */
    private static function nameKey(string $name): string
    {
        $words = self::words($name);
        sort($words);

        return implode(' ', $words);
    }

    /**
     * Lower-case Latin words without accents, punctuation or filler ("the", "of", "and"); "St." is "Saint".
     *
     * @return list<string>
     */
    private static function words(string $name): array
    {
        $text = (string) preg_replace('/[^a-z]+/', ' ', Str::lower(Str::ascii(str_replace('&', ' and ', $name))));
        $words = array_map(fn (string $word) => $word === 'st' ? 'saint' : $word, explode(' ', $text));

        return array_values(array_unique(array_filter($words, fn (string $word) => $word !== '' && ! in_array($word, ['the', 'of', 'and'], true))));
    }

    /**
     * Items as { id, name } (or value / text, any case).
     *
     * @return array<int, string>
     */
    private static function list(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $list = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $id = EuroAssistDraft::pick($item, ['id', 'value', 'key', 'code']);
            $name = EuroAssistDraft::pick($item, ['name', 'nameEn', 'englishName', 'text', 'title', 'type', 'typeName', 'policyTypeName', 'nameAr', 'description']);

            if (is_numeric($id)) {
                $list[(int) $id] = is_scalar($name) && trim((string) $name) !== '' ? trim((string) $name) : (string) $id;
            }
        }

        return $list;
    }

    /**
     * Codes sent with each country besides its id: ISO alpha-2 letters (fields such as isoCode, code,
     * alpha2) and ISO numeric codes (isoNumeric…).
     *
     * @return array<int, list<string>>
     */
    private static function codes(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $codes = [];

        foreach ($items as $item) {
            $id = is_array($item) ? EuroAssistDraft::pick($item, ['id', 'value', 'key', 'code']) : null;

            if (! is_numeric($id)) {
                continue;
            }

            $found = [];

            foreach ($item as $field => $value) {
                $field = (string) $field;

                // Not dialling, postal or currency codes (Libya's dialling code 218 is Ecuador's ISO number).
                if (preg_match('/iso|code|alpha|numeric/i', $field) !== 1 || preg_match('/phone|dial|call|tel|zip|post|currency/i', $field) === 1) {
                    continue;
                }

                if (is_string($value) && preg_match('/^[A-Za-z]{2}$/', trim($value)) === 1) {
                    $found[] = strtoupper(trim($value));
                } elseif (is_numeric($value) && preg_match('/iso|numeric/i', $field) === 1) {
                    $found[] = (string) (int) $value;
                }
            }

            if ($found !== []) {
                $codes[(int) $id] = $found;
            }
        }

        return $codes;
    }
}
