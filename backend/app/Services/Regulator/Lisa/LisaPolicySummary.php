<?php

namespace App\Services\Regulator\Lisa;

use Carbon\CarbonImmutable;

/** One row of GET /policies. */
final readonly class LisaPolicySummary
{
    /** Stored state of a cancelled policy (with ة). Active ones are "جديد". */
    public const CANCELLED = 'ملغاة';

    public function __construct(
        public string $id,
        public string $policyNo,
        public string $insuredsName,
        public ?string $plateNo,
        public string $totalPremium,
        public ?CarbonImmutable $fromNoonOf,
        public ?CarbonImmutable $toNoonOf,
        public ?string $state,
    ) {}

    /** @param  array<string, mixed>  $row */
    public static function fromArray(array $row): self
    {
        return new self(
            id: (string) ($row['id'] ?? ''),
            policyNo: (string) ($row['policyNo'] ?? ''),
            insuredsName: (string) ($row['insuredsName'] ?? ''),
            plateNo: isset($row['plateNo']) ? (string) $row['plateNo'] : null,
            totalPremium: LisaAmount::format($row['totalPremium'] ?? 0),
            fromNoonOf: LisaClient::date($row['fromNoonOf'] ?? null),
            toNoonOf: LisaClient::date($row['toNoonOf'] ?? null),
            state: isset($row['state']) ? (string) $row['state'] : null,
        );
    }

    public function isCancelled(): bool
    {
        return $this->state === self::CANCELLED;
    }
}
