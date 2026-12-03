<?php

namespace App\Services\Travel\EuroAssist;

/**
 * GET /Policy/getPloiciesLookUps: the plans, zones, countries, policy types and relationships the
 * company's account may use, each as id => name.
 */
final readonly class EuroAssistLookups
{
    /**
     * @param  array<int, string>  $policyTypes
     * @param  array<int, string>  $plans
     * @param  array<int, string>  $zones
     * @param  array<int, string>  $countries
     * @param  array<int, string>  $relationships
     */
    public function __construct(
        public array $policyTypes,
        public array $plans,
        public array $zones,
        public array $countries,
        public array $relationships,
    ) {}

    /**
     * @param  array<string, mixed>  $body
     */
    public static function fromArray(array $body): self
    {
        return new self(
            policyTypes: self::list(EuroAssistDraft::pick($body, ['ploicyTypes', 'policyTypes'])),
            plans: self::list(EuroAssistDraft::pick($body, ['plans'])),
            zones: self::list(EuroAssistDraft::pick($body, ['zones'])),
            countries: self::list(EuroAssistDraft::pick($body, ['countries'])),
            relationships: self::list(EuroAssistDraft::pick($body, ['relationships'])),
        );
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
            $name = EuroAssistDraft::pick($item, ['name', 'nameEn', 'englishName', 'text', 'title', 'nameAr', 'description']);

            if (is_numeric($id)) {
                $list[(int) $id] = is_scalar($name) ? trim((string) $name) : (string) $id;
            }
        }

        return $list;
    }
}
