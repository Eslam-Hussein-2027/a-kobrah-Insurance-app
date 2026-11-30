<?php

namespace App\Services\Regulator\Lisa;

use Carbon\CarbonImmutable;

/**
 * POST /inquiry: the official premium for a policy, without reserving anything.
 * totalPremium = netPremium + tax + supervisionFees + stamp + issuingFees (3 decimals, no rounding).
 */
final readonly class LisaQuote
{
    /**
     * @param  list<string>  $warnings
     */
    public function __construct(
        public string $netPremium,
        public string $tax,
        public string $supervisionFees,
        public string $stamp,
        public string $issuingFees,
        public string $totalPremium,
        public ?CarbonImmutable $fromNoonOf,
        public ?CarbonImmutable $toNoonOf,
        public array $warnings,
    ) {}

    /** @param  array<string, mixed>  $body */
    public static function fromArray(array $body): self
    {
        return new self(
            netPremium: LisaAmount::format($body['netPremium'] ?? 0),
            tax: LisaAmount::format($body['tax'] ?? 0),
            supervisionFees: LisaAmount::format($body['supervisionFees'] ?? 0),
            stamp: LisaAmount::format($body['stamp'] ?? 0),
            issuingFees: LisaAmount::format($body['issuingFees'] ?? 0),
            totalPremium: LisaAmount::format($body['totalPremium'] ?? 0),
            fromNoonOf: LisaClient::date($body['fromNoonOf'] ?? null),
            toNoonOf: LisaClient::date($body['toNoonOf'] ?? null),
            warnings: array_values(array_map('strval', (array) ($body['warnings'] ?? []))),
        );
    }
}
