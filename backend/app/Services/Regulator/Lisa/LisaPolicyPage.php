<?php

namespace App\Services\Regulator\Lisa;

/** GET /policies: one page of the company's policies. */
final readonly class LisaPolicyPage
{
    /**
     * @param  list<LisaPolicySummary>  $items
     */
    public function __construct(
        public array $items,
        public int $pageNumber,
        public int $totalPages,
        public int $totalCount,
    ) {}

    /** @param  array<string, mixed>  $body */
    public static function fromArray(array $body): self
    {
        return new self(
            items: array_values(array_map(
                fn ($row) => LisaPolicySummary::fromArray((array) $row),
                (array) ($body['items'] ?? []),
            )),
            pageNumber: (int) ($body['pageNumber'] ?? 1),
            totalPages: (int) ($body['totalPages'] ?? 0),
            totalCount: (int) ($body['totalCount'] ?? 0),
        );
    }
}
