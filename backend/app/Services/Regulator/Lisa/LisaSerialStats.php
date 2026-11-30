<?php

namespace App\Services\Regulator\Lisa;

/** GET /serial-codes/stats: the company's pool of policy codes. */
final readonly class LisaSerialStats
{
    public function __construct(
        public int $total,
        /** Active + cancelled. */
        public int $used,
        /** Still available: each issued policy takes one. */
        public int $unused,
        public int $active,
        public int $cancelled,
    ) {}

    /** @param  array<string, mixed>  $body */
    public static function fromArray(array $body): self
    {
        return new self(
            total: (int) ($body['totalCount'] ?? 0),
            used: (int) ($body['usedCount'] ?? 0),
            unused: (int) ($body['unusedCount'] ?? 0),
            active: (int) ($body['activeCount'] ?? 0),
            cancelled: (int) ($body['cancelledCount'] ?? 0),
        );
    }

    /** @return array<string, int> */
    public function toArray(): array
    {
        return [
            'total' => $this->total,
            'used' => $this->used,
            'unused' => $this->unused,
            'active' => $this->active,
            'cancelled' => $this->cancelled,
        ];
    }
}
